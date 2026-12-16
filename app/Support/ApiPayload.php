<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Models\Announcement;
use App\Models\Category;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;

final class ApiPayload
{
    public const KHR_RATE = 4100;

    /**
     * Resolve relative or localhost storage URLs against the incoming HTTP host
     * so Android emulators (10.0.2.2) and LAN devices receive reachable asset URLs.
     */
    public static function resolveUrl(Request $request, ?string $rawUrl): ?string
    {
        if ($rawUrl === null || trim($rawUrl) === '') {
            return null;
        }

        $url = trim($rawUrl);
        $base = rtrim($request->getSchemeAndHttpHost().$request->getBasePath(), '/');

        if (str_starts_with($url, '/')) {
            return $base.$url;
        }

        $parts = parse_url($url);
        if (! is_array($parts) || empty($parts['host'])) {
            return $base.'/'.ltrim($url, '/');
        }

        $host = strtolower((string) $parts['host']);
        if (in_array($host, ['localhost', '127.0.0.1'], true)) {
            $path = $parts['path'] ?? '';
            $query = isset($parts['query']) ? '?'.$parts['query'] : '';

            return $base.$path.$query;
        }

        return $url;
    }

    public static function centsToKhr(int|float|string|null $cents): int
    {
        return (int) round(Money::toMajorUnits($cents) * self::KHR_RATE);
    }

    /**
     * Determine mobile role string (ADMIN | STAFF | USER) from Laravel RBAC.
     */
    public static function resolveMobileRole(User $user): string
    {
        if ($user->isSuperAdmin() || $user->isUniversityManager()) {
            return 'ADMIN';
        }

        if ($user->isUniversityStaff() || $user->counters()->exists() || $user->activeVendors()->exists()) {
            return 'STAFF';
        }

        return 'USER';
    }

    /**
     * Resolve counters accessible to a staff, vendor, or admin user.
     *
     * @return Collection<int, Counter>
     */
    public static function accessibleCounters(User $user): Collection
    {
        $counters = Counter::query()->orderBy('name')->get();

        if ($user->isSuperAdmin() || $user->isUniversityManager()) {
            return $counters;
        }

        return $counters->filter(fn (Counter $counter): bool => $user->hasCounterAccess($counter))->values();
    }

    /**
     * @return array<string, mixed>
     */
    public static function user(Request $request, User $user): array
    {
        $user->loadMissing('wallet');

        $balanceCents = (int) round((float) ($user->wallet?->balance ?? 0));
        $ordersQuery = $user->orders()->where('status', '!=', OrderStatus::Cancelled->value);
        $ordersCount = (clone $ordersQuery)->count();
        $totalSpentCents = (int) round((float) (clone $ordersQuery)->sum('total_amount'));
        $favoriteIds = $user->favoriteMenuItems()->pluck('menu_items.id')->map(fn ($id): int => (int) $id)->values()->all();
        $role = self::resolveMobileRole($user);

        $managedCounters = in_array($role, ['ADMIN', 'STAFF'], true)
            ? self::accessibleCounters($user)->map(fn (Counter $c): array => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'location' => $c->location,
                'status' => $c->status,
            ])->all()
            : [];

        return array_merge($user->toArray(), [
            'campus_id' => $user->campusId(),
            'student_id' => $user->student_id ?: $user->campusId(),
            'role' => $role,
            'avatar_url' => self::resolveUrl($request, $user->avatarUrl()),
            'wallet_balance_cents' => $balanceCents,
            'wallet_balance_usd' => Money::toMajorUnits($balanceCents),
            'wallet_balance_khr' => self::centsToKhr($balanceCents),
            'formatted_wallet_balance' => Money::format($balanceCents),
            'formatted_wallet_balance_khr' => Money::formatKhr($balanceCents, self::KHR_RATE),
            'orders_count' => $ordersCount,
            'total_spent_cents' => $totalSpentCents,
            'total_spent_khr' => self::centsToKhr($totalSpentCents),
            'formatted_total_spent' => Money::format($totalSpentCents),
            'formatted_total_spent_khr' => Money::formatKhr($totalSpentCents, self::KHR_RATE),
            'favorite_menu_item_ids' => $favoriteIds,
            'managed_counters' => $managedCounters,
        ]);
    }

    /**
     * Map rich cafeteria categories onto the mobile quick-filter buckets while keeping exact category names.
     */
    public static function mapMobileCategory(?string $categoryName): string
    {
        $lower = strtolower(trim((string) $categoryName));

        if ($lower === '') {
            return 'Main';
        }

        if (str_contains($lower, 'drink') || str_contains($lower, 'beverage') || str_contains($lower, 'coffee') || str_contains($lower, 'tea') || str_contains($lower, 'juice')) {
            return 'Drinks';
        }

        if (str_contains($lower, 'snack') || str_contains($lower, 'dessert') || str_contains($lower, 'pastry') || str_contains($lower, 'sweet') || str_contains($lower, 'bakery')) {
            return 'Snacks';
        }

        return 'Main';
    }

    /**
     * @return array<string, mixed>
     */
    public static function category(Request $request, Category $category): array
    {
        return array_merge($category->toArray(), [
            'mobile_category' => self::mapMobileCategory($category->name),
            'resolved_image_url' => self::resolveUrl($request, $category->image_url),
        ]);
    }

    /**
     * @param  array<int, int>  $favoriteLookup
     * @return array<string, mixed>
     */
    public static function menuItem(Request $request, MenuItem $item, array $favoriteLookup = []): array
    {
        $item->loadMissing(['category', 'counter']);

        $priceCents = (int) round((float) $item->price);
        $categoryName = $item->category?->name ?? 'Main Dishes';
        $ratingAvg = (float) ($item->rating_avg ?? 4.6);
        $ratingCount = (int) ($item->rating_count ?? 1);

        return array_merge($item->toArray(), [
            'price_cents' => $priceCents,
            'price_usd' => Money::toMajorUnits($priceCents),
            'price_khr' => self::centsToKhr($priceCents),
            'formatted_price' => Money::format($priceCents),
            'formatted_price_khr' => Money::formatKhr($priceCents, self::KHR_RATE),
            'formatted_price_dual' => Money::formatDual($priceCents, self::KHR_RATE),
            'resolved_image_url' => self::resolveUrl($request, $item->image_url),
            'category_name' => $categoryName,
            'mobile_category' => self::mapMobileCategory($categoryName),
            'counter_name' => $item->counter?->name ?? 'Main Counter',
            'counter_location' => $item->counter?->location,
            'rating_avg_float' => round($ratingAvg > 0 ? $ratingAvg : 4.6, 1),
            'rating_count_int' => max(1, $ratingCount),
            'is_favorite' => isset($favoriteLookup[$item->id]),
            'dietary_tags_resolved' => $item->resolvedDietaryTags(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function order(Request $request, Order $order, bool $sandboxAvailable = false): array
    {
        $order->loadMissing(['items.menuItem', 'counter', 'user', 'payment']);

        $totalCents = (int) round((float) $order->total_amount);
        $discountCents = (int) round((float) ($order->discount_amount ?? 0));

        $summaryParts = [];
        $formattedItems = [];
        /** @var OrderItem $orderItem */
        foreach ($order->items as $orderItem) {
            $itemName = $orderItem->menuItem?->name ?? ('Item #'.$orderItem->menu_item_id);
            $itemPriceCents = (int) round((float) $orderItem->price);
            $summaryParts[] = $orderItem->quantity.'x '.$itemName;
            $formattedItems[] = array_merge($orderItem->toArray(), [
                'name' => $itemName,
                'price_cents' => $itemPriceCents,
                'price_usd' => Money::toMajorUnits($itemPriceCents),
                'price_khr' => self::centsToKhr($itemPriceCents),
                'formatted_price' => Money::format($itemPriceCents),
                'formatted_price_khr' => Money::formatKhr($itemPriceCents, self::KHR_RATE),
                'resolved_image_url' => self::resolveUrl($request, $orderItem->menuItem?->image_url),
            ]);
        }

        $ahead = 0;
        if (in_array($order->status, [OrderStatus::Pending, OrderStatus::Preparing], true)) {
            $ahead = Order::query()
                ->when($order->counter_id !== null, fn ($q) => $q->where('counter_id', $order->counter_id))
                ->kitchenVisible()
                ->whereIn('status', [OrderStatus::Pending->value, OrderStatus::Preparing->value])
                ->where('id', '<', $order->id)
                ->count();
        }

        $estWait = match ($order->status) {
            OrderStatus::Pending => ($ahead + 1) * 4,
            OrderStatus::Preparing => max(2, ($ahead + 1) * 2),
            default => 0,
        };

        $mobileStatus = match ($order->status) {
            OrderStatus::Pending => 'Pending',
            OrderStatus::Preparing => 'Preparing',
            OrderStatus::Ready => 'Ready',
            OrderStatus::Completed => 'Completed',
            OrderStatus::Cancelled => 'Cancelled',
        };

        return array_merge($order->toArray(), [
            'pickup_code' => $order->pickupCode(),
            'status_value' => $order->status->value,
            'status_label' => $order->status->label(),
            'mobile_status' => $mobileStatus,
            'is_paid' => $order->isPaid(),
            'is_cash_due' => $order->isCashDue(),
            'is_awaiting_payment' => $order->isAwaitingPayment(),
            'payment_status_label' => $order->paymentStatusLabel(),
            'payment_method_label' => $order->paymentMethodLabel(),
            'service_mode_label' => $order->serviceModeLabel(),
            'pickup_slot_label' => $order->pickupSlotLabel(),
            'total_cents' => $totalCents,
            'total_usd' => Money::toMajorUnits($totalCents),
            'total_khr' => self::centsToKhr($totalCents),
            'formatted_total' => Money::format($totalCents),
            'formatted_total_khr' => Money::formatKhr($totalCents, self::KHR_RATE),
            'discount_cents' => $discountCents,
            'counter_name' => $order->counter?->name ?? 'Main Counter',
            'counter_location' => $order->counter?->location,
            'student_id' => $order->user?->student_id ?: ($order->user?->campusId() ?? 'Guest'),
            'customer_name' => $order->user?->name ?? 'Student',
            'items_summary' => implode(', ', $summaryParts),
            'items' => $formattedItems,
            'orders_ahead' => $ahead,
            'estimated_wait_mins' => $estWait,
            'can_cancel' => $order->status === OrderStatus::Pending,
            'created_at_formatted' => $order->created_at?->format('M d, Y - h:i A') ?? 'Just now',
            'created_at_human' => $order->created_at?->diffForHumans() ?? 'Just now',
            'payment_detail' => $order->payment ? self::payment($order->payment, $sandboxAvailable) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function payment(Payment $payment, bool $sandboxAvailable = false): array
    {
        $amountCents = (int) round((float) $payment->amount);

        return [
            'id' => $payment->id,
            'reference' => $payment->reference,
            'method' => $payment->method,
            'status' => $payment->status,
            'amount' => $payment->amount,
            'amount_cents' => $amountCents,
            'amount_usd' => Money::toMajorUnits($amountCents),
            'amount_khr' => self::centsToKhr($amountCents),
            'formatted_amount' => Money::format($amountCents),
            'formatted_amount_khr' => Money::formatKhr($amountCents, self::KHR_RATE),
            'currency' => $payment->currency,
            'khqr_payload' => $payment->khqr_payload,
            'khqr_md5' => $payment->khqr_md5,
            'seconds_remaining' => $payment->secondsRemaining(),
            'is_sandbox_available' => $sandboxAvailable,
            'expires_at' => $payment->expires_at?->toIso8601String(),
            'paid_at' => $payment->paid_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function notification(DatabaseNotification $notification): array
    {
        $data = is_array($notification->data) ? $notification->data : [];
        $category = strtolower((string) ($data['category'] ?? 'general'));

        $mobileType = match (true) {
            str_contains($category, 'promo') || str_contains($category, 'announcement') => 'Promo',
            str_contains($category, 'order') || str_contains($category, 'payment') => 'Order',
            default => 'Info',
        };

        return [
            'id' => $notification->id,
            'category' => $category,
            'mobile_type' => $mobileType,
            'title' => (string) ($data['title'] ?? 'CampusBite Update'),
            'message' => (string) ($data['message'] ?? 'You have a new update.'),
            'is_read' => $notification->read_at !== null,
            'created_at' => $notification->created_at?->toIso8601String(),
            'created_at_human' => $notification->created_at?->diffForHumans() ?? 'Just now',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function announcement(Announcement $announcement): array
    {
        return [
            'id' => $announcement->id,
            'title' => $announcement->title,
            'body' => $announcement->body,
            'category' => $announcement->category,
            'category_label' => $announcement->categoryLabel(),
            'published_at' => $announcement->published_at?->toIso8601String(),
            'published_at_human' => $announcement->published_at?->diffForHumans() ?? 'Today',
        ];
    }
}
