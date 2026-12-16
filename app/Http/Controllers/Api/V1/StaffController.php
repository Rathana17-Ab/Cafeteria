<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use App\Services\BakongKhqrService;
use App\Services\NotificationDispatcher;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Support\ApiPayload;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    /**
     * List kitchen-visible orders across counters accessible to the authenticated staff/admin.
     */
    public function orders(Request $request, BakongKhqrService $khqr): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $this->isStaffOrAdmin($user)) {
            return response()->json(['message' => 'Staff or administrator access required.'], 403);
        }

        $query = Order::query()
            ->kitchenVisible()
            ->with(['items.menuItem', 'counter', 'user', 'payment']);

        if (! $user->isSuperAdmin() && ! $user->isUniversityManager()) {
            $counterIds = ApiPayload::accessibleCounters($user)->pluck('id')->all();
            $query->whereIn('counter_id', $counterIds);
        } elseif ($request->filled('counter_id')) {
            $query->where('counter_id', $request->integer('counter_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->value());
        }

        $orders = (clone $query)->latest()->take(60)->get();

        $completedPaidQuery = (clone $query)
            ->where('status', OrderStatus::Completed->value)
            ->where('payment_status', Order::PAYMENT_PAID);

        $completedPaidCount = (clone $completedPaidQuery)->count();
        $totalRevenueCents = (int) round((float) (clone $completedPaidQuery)->sum('total_amount'));
        $sandbox = $khqr->isSandboxAvailable();

        return response()->json([
            'orders' => $orders->map(fn (Order $o): array => ApiPayload::order($request, $o, $sandbox))->values(),
            'stats' => [
                'completed_paid_count' => $completedPaidCount,
                'total_revenue_cents' => $totalRevenueCents,
                'total_revenue_khr' => ApiPayload::centsToKhr($totalRevenueCents),
                'formatted_revenue' => Money::format($totalRevenueCents),
                'formatted_revenue_khr' => Money::formatKhr($totalRevenueCents, ApiPayload::KHR_RATE),
            ],
        ]);
    }

    /**
     * Transition an order's kitchen status (preparing, ready, completed, cancelled).
     */
    public function updateOrderStatus(
        Request $request,
        Order $order,
        OrderService $orders,
        BakongKhqrService $khqr,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        if (! $this->canManageOrder($user, $order)) {
            return response()->json(['message' => 'You do not have permission to manage this order.'], 403);
        }

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['preparing', 'ready', 'completed', 'cancelled'])],
        ]);

        $target = OrderStatus::from((string) $validated['status']);

        if ($order->isCashDue() && $target === OrderStatus::Completed) {
            return response()->json([
                'message' => 'Please confirm cash payment received before marking this order Completed.',
            ], 422);
        }

        if (! $orders->transition($order, $target)) {
            return response()->json([
                'message' => "Cannot move order from {$order->status->label()} to {$target->label()}.",
            ], 422);
        }

        $order->refresh();

        return response()->json([
            'message' => "Order #{$order->reference_no} updated to {$target->label()}.",
            'order' => ApiPayload::order($request, $order, $khqr->isSandboxAvailable()),
        ]);
    }

    /**
     * Confirm cash collection at handover for a cash-due order.
     */
    public function confirmCash(
        Request $request,
        Order $order,
        PaymentService $payments,
        BakongKhqrService $khqr,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        if (! $this->canManageOrder($user, $order)) {
            return response()->json(['message' => 'You do not have permission to manage this order.'], 403);
        }

        if (! $payments->confirmCashPayment($order, $user)) {
            return response()->json([
                'message' => 'This order is not awaiting cash payment.',
            ], 422);
        }

        $order->refresh();

        return response()->json([
            'message' => "Cash payment confirmed for #{$order->reference_no}.",
            'order' => ApiPayload::order($request, $order, $khqr->isSandboxAvailable()),
        ]);
    }

    /**
     * List menu items managed by the authenticated staff/admin.
     */
    public function menu(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $this->isStaffOrAdmin($user)) {
            return response()->json(['message' => 'Staff or administrator access required.'], 403);
        }

        $query = MenuItem::with(['category', 'counter'])->orderBy('name');

        if (! $user->isSuperAdmin() && ! $user->isUniversityManager()) {
            $counterIds = ApiPayload::accessibleCounters($user)->pluck('id')->all();
            $query->whereIn('counter_id', $counterIds);
        }

        $items = $query->get()->map(fn (MenuItem $item): array => ApiPayload::menuItem($request, $item))->values();

        return response()->json($items);
    }

    /**
     * Create a new menu item from the mobile Manage Menu dashboard.
     */
    public function storeMenuItem(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $this->isStaffOrAdmin($user)) {
            return response()->json(['message' => 'Staff or administrator access required.'], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price_cents' => ['nullable', 'integer', 'min:1'],
            'price_khr' => ['nullable', 'integer', 'min:100'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'category_name' => ['nullable', 'string', 'max:100'],
            'counter_id' => ['nullable', 'integer', 'exists:counters,id'],
            'is_available' => ['nullable', 'boolean'],
        ]);

        $priceCents = isset($validated['price_cents'])
            ? (int) $validated['price_cents']
            : (isset($validated['price_khr'])
                ? max(1, (int) round(((int) $validated['price_khr'] / ApiPayload::KHR_RATE) * 100))
                : 250);

        $categoryId = isset($validated['category_id'])
            ? (int) $validated['category_id']
            : $this->resolveDefaultCategoryId((string) ($validated['category_name'] ?? 'Main'));

        $counterId = $this->resolveTargetCounterId($user, isset($validated['counter_id']) ? (int) $validated['counter_id'] : null);
        if ($counterId === false) {
            return response()->json(['message' => 'You do not have permission for that counter.'], 403);
        }

        $item = MenuItem::create([
            'name' => trim((string) $validated['name']),
            'description' => isset($validated['description']) && trim((string) $validated['description']) !== ''
                ? trim((string) $validated['description'])
                : 'Freshly prepared campus cafeteria dish.',
            'price' => $priceCents,
            'category_id' => $categoryId,
            'counter_id' => $counterId,
            'is_available' => array_key_exists('is_available', $validated) ? (bool) $validated['is_available'] : true,
        ]);

        return response()->json([
            'message' => 'Menu item created successfully.',
            'item' => ApiPayload::menuItem($request, $item),
        ], 201);
    }

    /**
     * Update availability, price, or details of a menu item.
     */
    public function updateMenuItem(
        Request $request,
        MenuItem $menuItem,
        NotificationDispatcher $notifications,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        if (! $this->canManageMenuItem($user, $menuItem)) {
            return response()->json(['message' => 'You do not have permission to edit this menu item.'], 403);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'price_cents' => ['sometimes', 'integer', 'min:1'],
            'price_khr' => ['sometimes', 'integer', 'min:100'],
            'is_available' => ['sometimes', 'boolean'],
        ]);

        $wasAvailable = (bool) $menuItem->is_available;
        $updates = [];

        if (isset($validated['name'])) {
            $updates['name'] = trim((string) $validated['name']);
        }
        if (array_key_exists('description', $validated)) {
            $updates['description'] = $validated['description'];
        }
        if (isset($validated['price_cents'])) {
            $updates['price'] = (int) $validated['price_cents'];
        } elseif (isset($validated['price_khr'])) {
            $updates['price'] = max(1, (int) round(((int) $validated['price_khr'] / ApiPayload::KHR_RATE) * 100));
        }
        if (array_key_exists('is_available', $validated)) {
            $updates['is_available'] = (bool) $validated['is_available'];
        }

        $menuItem->update($updates);

        if ($wasAvailable && isset($updates['is_available']) && $updates['is_available'] === false) {
            $notifications->notifyStockAlert($menuItem, 'out_of_stock');
        }

        return response()->json([
            'message' => 'Menu item updated successfully.',
            'item' => ApiPayload::menuItem($request, $menuItem->fresh(['category', 'counter']) ?? $menuItem),
        ]);
    }

    /**
     * Delete a menu item managed by the authenticated staff/admin.
     */
    public function destroyMenuItem(Request $request, MenuItem $menuItem): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $this->canManageMenuItem($user, $menuItem)) {
            return response()->json(['message' => 'You do not have permission to delete this menu item.'], 403);
        }

        $menuItem->delete();

        return response()->json([
            'message' => 'Menu item deleted successfully.',
        ]);
    }

    private function isStaffOrAdmin(User $user): bool
    {
        return in_array(ApiPayload::resolveMobileRole($user), ['ADMIN', 'STAFF'], true);
    }

    private function canManageOrder(User $user, Order $order): bool
    {
        if ($user->isSuperAdmin() || $user->isUniversityManager()) {
            return true;
        }

        if ($order->counter_id === null) {
            return false;
        }

        $counter = $order->relationLoaded('counter') ? $order->counter : Counter::find($order->counter_id);

        return $counter !== null && $user->hasCounterAccess($counter);
    }

    private function canManageMenuItem(User $user, MenuItem $menuItem): bool
    {
        if ($user->isSuperAdmin() || $user->isUniversityManager()) {
            return true;
        }

        if ($menuItem->counter_id === null) {
            return false;
        }

        $counter = $menuItem->relationLoaded('counter') ? $menuItem->counter : Counter::find($menuItem->counter_id);

        return $counter !== null && $user->hasCounterAccess($counter);
    }

    private function resolveDefaultCategoryId(string $mobileCat): int
    {
        $clean = strtolower(trim($mobileCat));

        $preferred = match ($clean) {
            'drinks', 'beverages' => Category::query()->where('name', 'like', '%Beverage%')->orWhere('name', 'like', '%Drink%')->first(),
            'snacks', 'desserts' => Category::query()->where('name', 'like', '%Snack%')->orWhere('name', 'like', '%Dessert%')->first(),
            default => Category::query()->orderBy('id')->first(),
        };

        if ($preferred !== null) {
            return $preferred->id;
        }

        return Category::firstOrCreate(['name' => 'Main Dishes'])->id;
    }

    private function resolveTargetCounterId(User $user, ?int $requestedCounterId): int|null|false
    {
        if ($user->isSuperAdmin() || $user->isUniversityManager()) {
            if ($requestedCounterId !== null) {
                return $requestedCounterId;
            }

            return Counter::query()->where('status', 'active')->value('id');
        }

        $accessible = ApiPayload::accessibleCounters($user);
        if ($requestedCounterId !== null) {
            return $accessible->contains('id', $requestedCounterId) ? $requestedCounterId : false;
        }

        /** @var Counter|null $first */
        $first = $accessible->first();

        return $first !== null ? $first->id : false;
    }
}
