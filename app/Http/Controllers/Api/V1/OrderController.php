<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Exceptions\InsufficientFunds;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreOrderRequest;
use App\Models\Order;
use App\Models\User;
use App\Models\Wallet;
use App\Services\BakongKhqrService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Support\ApiPayload;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /**
     * List all orders for the authenticated user.
     */
    public function index(Request $request, BakongKhqrService $khqr): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $sandbox = $khqr->isSandboxAvailable();

        $orders = Order::with(['items.menuItem', 'counter', 'payment', 'user'])
            ->where('user_id', $user->id)
            ->latest()
            ->get()
            ->map(fn (Order $order): array => ApiPayload::order($request, $order, $sandbox));

        return response()->json($orders);
    }

    /**
     * Place a new order (supporting multi-counter split tickets, wallet, counter cash, and KHQR).
     */
    public function store(
        StoreOrderRequest $request,
        OrderService $orders,
        BakongKhqrService $khqr,
    ): JsonResponse {
        $validated = $request->validated();

        /** @var User $user */
        $user = $request->user();

        $paymentMethod = $this->normalizePaymentMethod((string) ($validated['payment_method'] ?? 'campus_wallet'));
        $serviceMode = $this->normalizeServiceMode((string) ($validated['service_mode'] ?? 'pickup'));
        [$pickupSlot, $notes] = $this->normalizePickupAndNotes(
            $validated['pickup_slot'] ?? null,
            $validated['pickup_time'] ?? null,
            $validated['notes'] ?? null,
        );

        if ($paymentMethod === 'campus_wallet' && ! $user->wallet()->exists()) {
            Wallet::firstOrCreate(['user_id' => $user->id], ['balance' => 0]);
        }

        $quantities = [];
        $customizations = [];

        foreach ($validated['items'] as $item) {
            $menuItemId = (int) $item['menu_item_id'];
            $quantities[$menuItemId] = ($quantities[$menuItemId] ?? 0) + (int) $item['quantity'];

            if (isset($item['customizations']) && is_array($item['customizations'])) {
                $customizations[$menuItemId] = $item['customizations'];
            }
        }

        try {
            $created = $orders->placeSplitByCounter(
                $user,
                $quantities,
                $notes,
                $pickupSlot,
                [
                    'customizations' => $customizations,
                    'service_mode' => $serviceMode,
                    'payment_method' => $paymentMethod,
                    'promo_code' => $validated['promo_code'] ?? null,
                    'redeem_bite_points' => (bool) ($validated['redeem_bite_points'] ?? false),
                ],
            );
        } catch (InsufficientFunds $e) {
            return response()->json([
                'message' => 'Insufficient wallet balance.',
                'balance' => $e->available,
                'required' => $e->required,
            ], 422);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $sandbox = $khqr->isSandboxAvailable();
        $formattedOrders = $created
            ->map(fn (Order $o): array => ApiPayload::order($request, $o, $sandbox))
            ->values();

        /** @var Order|null $firstOrder */
        $firstOrder = $created->first();
        $paymentPayload = ($firstOrder !== null && $firstOrder->payment !== null)
            ? ApiPayload::payment($firstOrder->payment, $sandbox)
            : null;

        return response()->json([
            'message' => $created->count() > 1
                ? "Order placed across {$created->count()} counters."
                : 'Order placed successfully.',
            'order' => $formattedOrders->first(),
            'orders' => $formattedOrders->all(),
            'payment' => $paymentPayload,
        ], 201);
    }

    /**
     * Show a single order's details with live queue position and wait estimate.
     */
    public function show(Request $request, int $id, BakongKhqrService $khqr): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $order = Order::with(['items.menuItem', 'counter', 'payment', 'user'])
            ->where('user_id', $user->id)
            ->findOrFail($id);

        return response()->json(ApiPayload::order($request, $order, $khqr->isSandboxAvailable()));
    }

    /**
     * Allow a student to cancel their own pending order (with automatic wallet refund if paid via wallet).
     */
    public function cancel(
        Request $request,
        int $id,
        OrderService $orders,
        PaymentService $payments,
        BakongKhqrService $khqr,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        $order = Order::with(['items.menuItem', 'counter', 'payment', 'user'])
            ->where('user_id', $user->id)
            ->findOrFail($id);

        if ($order->status !== OrderStatus::Pending) {
            return response()->json([
                'message' => 'This order is already being prepared or completed and cannot be cancelled.',
            ], 422);
        }

        if ($order->isAwaitingPayment() && $order->payment !== null) {
            $payments->cancelPayment($order->payment);
            $order->refresh();

            return response()->json([
                'message' => "Order #{$order->reference_no} cancelled.",
                'order' => ApiPayload::order($request, $order, $khqr->isSandboxAvailable()),
            ]);
        }

        $wasWalletPaid = $order->payment_method === 'campus_wallet' && $order->isPaid();

        if (! $orders->transition($order, OrderStatus::Cancelled)) {
            return response()->json([
                'message' => 'Unable to cancel this order right now.',
            ], 422);
        }

        $order->refresh();

        return response()->json([
            'message' => $wasWalletPaid
                ? "Order #{$order->reference_no} cancelled and refunded to your wallet."
                : "Order #{$order->reference_no} cancelled.",
            'order' => ApiPayload::order($request, $order, $khqr->isSandboxAvailable()),
        ]);
    }

    private function normalizePaymentMethod(string $raw): string
    {
        $clean = strtolower(trim($raw));

        return match (true) {
            in_array($clean, ['counter_cash', 'cash'], true) || str_contains($clean, 'cash') => 'counter_cash',
            in_array($clean, ['khqr_demo', 'khqr', 'aba', 'aba pay', 'acleda', 'wing'], true)
                || str_contains($clean, 'khqr')
                || str_contains($clean, 'aba')
                || str_contains($clean, 'acleda')
                || str_contains($clean, 'wing') => 'khqr_demo',
            default => 'campus_wallet',
        };
    }

    private function normalizeServiceMode(string $raw): string
    {
        $clean = strtolower(trim($raw));

        return match ($clean) {
            'dine_in', 'eat_in', 'dine-in' => 'dine_in',
            'take_away', 'takeaway', 'take-away' => 'take_away',
            default => 'pickup',
        };
    }

    /**
     * @return array{0: string, 1: string|null}
     */
    private function normalizePickupAndNotes(?string $rawSlot, ?string $rawTime, ?string $rawNotes): array
    {
        $validSlots = array_keys(Order::pickupSlotOptions());
        $slot = trim((string) $rawSlot);
        $time = trim((string) $rawTime);
        $notes = trim((string) $rawNotes);

        if ($slot !== '' && in_array($slot, $validSlots, true)) {
            $resolvedSlot = $slot;
        } else {
            $resolvedSlot = 'asap';
            if ($time === '' && $slot !== '') {
                $time = $slot;
            }
        }

        if ($time !== '' && ! str_contains(strtolower($notes), strtolower($time))) {
            $notes = $notes !== '' ? "{$notes} | Pickup: {$time}" : "Pickup: {$time}";
        }

        return [$resolvedSlot, $notes !== '' ? $notes : null];
    }
}
