<?php

namespace App\Services;

use App\Enums\CounterOwnershipType;
use App\Enums\OrderStatus;
use App\Enums\WalletTransactionType;
use App\Exceptions\InsufficientFunds;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\PromoCode;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Notifications\OrderPlacedNotification;
use App\Notifications\OrderReadyNotification;
use App\Notifications\WalletTransactionNotification;
use App\Support\StudentCartSummary;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Placing an order.
 *
 * The charge and the order are written in one transaction, so a student is
 * never charged for an order that does not exist and never gets an order that
 * was not paid for.
 */
class OrderService
{
    public function __construct(
        private readonly WalletService $wallets,
        private readonly PaymentService $payments,
        private readonly NotificationDispatcher $notifications,
        private readonly AgreementService $agreements,
        private readonly CashierSessionService $cashSessions,
        private readonly InventoryService $inventory,
        private readonly FinancialLedgerService $ledger,
    ) {}

    /**
     * Turn a basket into a paid, pending order.
     *
     * @param  array<int, int>  $quantities  menu item id => quantity
     * @param  array{customizations?: array<int|string, array<string, mixed>>, service_mode?: string, payment_method?: string, promo_code?: string|null, redeem_bite_points?: bool}  $options
     *
     * @throws InsufficientFunds when the wallet cannot cover the basket
     * @throws DomainException when nothing in the basket can actually be bought
     */
    public function place(
        User $user,
        array $quantities,
        ?string $notes = null,
        ?string $pickupSlot = null,
        array $options = [],
    ): Order {
        if ($quantities === []) {
            throw new DomainException('Your cart is empty.');
        }

        $paymentMethod = (string) ($options['payment_method'] ?? 'campus_wallet');
        if ($paymentMethod === 'counter_cash') {
            $this->guardActiveCashDueLimit($user);
        }

        $order = DB::transaction(function () use ($user, $quantities, $notes, $pickupSlot, $options, $paymentMethod): Order {
            $customizations = is_array($options['customizations'] ?? null) ? $options['customizations'] : [];
            $lines = $this->resolveLines($quantities, $customizations);
            $subtotal = array_sum(array_column($lines, 'subtotal'));

            [$promoCode, $promoDiscount, $pointsRedeemed, $pointsDiscount] = $this->resolveIncentives(
                $user,
                $subtotal,
                $options['promo_code'] ?? null,
                (bool) ($options['redeem_bite_points'] ?? false),
            );

            $order = $this->createOrderForLines(
                $user,
                $lines,
                $this->resolvePrimaryCounterId($lines),
                $notes,
                $pickupSlot,
                [
                    'service_mode' => $options['service_mode'] ?? 'pickup',
                    'payment_method' => $paymentMethod,
                    'promo_code' => $promoCode,
                    'discount_amount' => $promoDiscount + $pointsDiscount,
                    'points_redeemed' => $pointsRedeemed,
                ],
            );

            if ($paymentMethod === 'khqr_demo') {
                $this->payments->createKhqrBill($user, collect([$order]));
                $order->refresh();
            }

            $this->syncUserBitePoints($user, $pointsRedeemed, (int) ($order->points_earned ?? 0));

            return $order;
        });

        // Announced only once paid or accepted into kitchen queue (KHQR notifies on settlement).
        if (! $order->isAwaitingPayment()) {
            $this->notifications->notifyOrderPlaced($order);
        }

        return $order;
    }

    /**
     * Split a multi-counter basket into one ticket per counter inside a single
     * atomic transaction so each stall prepares its dishes in parallel.
     *
     * @param  array<int, int>  $quantities  menu item id => quantity
     * @param  array{customizations?: array<int|string, array<string, mixed>>, service_mode?: string, payment_method?: string, promo_code?: string|null, redeem_bite_points?: bool}  $options
     * @return Collection<int, Order>
     *
     * @throws InsufficientFunds when the wallet cannot cover all counter tickets
     * @throws DomainException when nothing in the basket can actually be bought
     */
    public function placeSplitByCounter(
        User $user,
        array $quantities,
        ?string $notes = null,
        ?string $pickupSlot = null,
        array $options = [],
    ): Collection {
        if ($quantities === []) {
            throw new DomainException('Your cart is empty.');
        }

        $paymentMethod = (string) ($options['payment_method'] ?? 'campus_wallet');
        if ($paymentMethod === 'counter_cash') {
            $this->guardActiveCashDueLimit($user);
        }

        $orders = DB::transaction(function () use ($user, $quantities, $notes, $pickupSlot, $options, $paymentMethod): Collection {
            $customizations = is_array($options['customizations'] ?? null) ? $options['customizations'] : [];
            $lines = $this->resolveLines($quantities, $customizations);
            $grandSubtotal = array_sum(array_column($lines, 'subtotal'));

            [$promoCode, $promoDiscount, $pointsRedeemed, $pointsDiscount] = $this->resolveIncentives(
                $user,
                $grandSubtotal,
                $options['promo_code'] ?? null,
                (bool) ($options['redeem_bite_points'] ?? false),
            );
            $totalDiscount = $promoDiscount + $pointsDiscount;

            $grouped = [];
            foreach ($lines as $line) {
                $groupKey = $line['counter_id'] ?? 0;
                $grouped[$groupKey][] = $line;
            }

            /** @var Collection<int, Order> $created */
            $created = new Collection;
            $groupCount = count($grouped);
            $idx = 0;
            $remainingDiscount = $totalDiscount;
            $remainingPoints = $pointsRedeemed;
            $earnedTotal = 0;

            foreach ($grouped as $counterKey => $counterLines) {
                $idx++;
                $isLast = $idx === $groupCount;
                $groupSubtotal = array_sum(array_column($counterLines, 'subtotal'));

                if ($isLast) {
                    $ticketDiscount = min((int) round($groupSubtotal), $remainingDiscount);
                    $ticketPoints = $remainingPoints;
                } else {
                    $ratio = $grandSubtotal > 0 ? ($groupSubtotal / $grandSubtotal) : 0;
                    $ticketDiscount = min((int) round($groupSubtotal), (int) round($totalDiscount * $ratio));
                    $ticketPoints = (int) round($pointsRedeemed * $ratio);
                    $remainingDiscount = max(0, $remainingDiscount - $ticketDiscount);
                    $remainingPoints = max(0, $remainingPoints - $ticketPoints);
                }

                $order = $this->createOrderForLines(
                    $user,
                    $counterLines,
                    $counterKey === 0 ? null : (int) $counterKey,
                    $notes,
                    $pickupSlot,
                    [
                        'service_mode' => $options['service_mode'] ?? 'pickup',
                        'payment_method' => $paymentMethod,
                        'promo_code' => $promoCode,
                        'discount_amount' => $ticketDiscount,
                        'points_redeemed' => $ticketPoints,
                    ],
                );
                $earnedTotal += (int) ($order->points_earned ?? 0);
                $created->push($order);
            }

            if ($paymentMethod === 'khqr_demo' && $created->isNotEmpty()) {
                $this->payments->createKhqrBill($user, $created);
                $created->each(fn (Order $order) => $order->refresh());
            }

            $this->syncUserBitePoints($user, $pointsRedeemed, $earnedTotal);

            return $created;
        });

        foreach ($orders as $order) {
            if (! $order->isAwaitingPayment()) {
                $this->notifications->notifyOrderPlaced($order);
            }
        }

        return $orders;
    }

    /**
     * Persist one paid order ticket and debit the wallet for its lines when using wallet payment.
     *
     * @param  list<array{menu_item_id: int, counter_id: int|null, quantity: int, price: float, subtotal: float, customizations: array<string, mixed>|null}>  $lines
     * @param  array{service_mode?: string, payment_method?: string, promo_code?: string|null, discount_amount?: int|float, points_redeemed?: int}  $meta
     */
    private function createOrderForLines(
        User $user,
        array $lines,
        ?int $counterId,
        ?string $notes,
        ?string $pickupSlot,
        array $meta = [],
    ): Order {
        $subtotal = round(array_sum(array_column($lines, 'subtotal')), 2);
        $discount = min($subtotal, max(0, round((float) ($meta['discount_amount'] ?? 0), 2)));
        $total = max(0, round($subtotal - $discount, 2));
        $paymentMethod = (string) ($meta['payment_method'] ?? 'campus_wallet');
        if (! array_key_exists($paymentMethod, Order::paymentMethodOptions())) {
            $paymentMethod = 'campus_wallet';
        }
        $serviceMode = (string) ($meta['service_mode'] ?? 'pickup');
        if (! array_key_exists($serviceMode, Order::serviceModeOptions())) {
            $serviceMode = 'pickup';
        }
        $pointsEarned = $total >= 100 ? (int) floor($total / 100) : ($total > 0 ? 1 : 0);

        $paymentStatus = match ($paymentMethod) {
            'khqr_demo' => Order::PAYMENT_AWAITING,
            'counter_cash' => Order::PAYMENT_CASH_DUE,
            default => Order::PAYMENT_PAID,
        };

        $counter = $counterId !== null ? Counter::find($counterId) : null;
        $ownershipType = $counter !== null ? $counter->ownership_type : CounterOwnershipType::UniversityOwned;
        $vendorId = $ownershipType === CounterOwnershipType::VendorOperated ? $counter?->vendor_id : null;
        $agreement = ($counter !== null && $ownershipType === CounterOwnershipType::VendorOperated)
            ? $this->agreements->resolveEffectiveAgreement($counter)
            : null;

        $order = Order::create([
            'user_id' => $user->id,
            'counter_id' => $counterId,
            'ownership_type' => $ownershipType,
            'vendor_id' => $vendorId,
            'business_agreement_id' => $agreement?->id,
            'status' => OrderStatus::Pending,
            'total_amount' => $total,
            'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
            'pickup_slot' => $pickupSlot ?: 'asap',
            'service_mode' => $serviceMode,
            'payment_method' => $paymentMethod,
            'payment_status' => $paymentStatus,
            'paid_at' => $paymentStatus === Order::PAYMENT_PAID ? now() : null,
            'promo_code' => $meta['promo_code'] ?? null,
            'discount_amount' => $discount,
            'points_redeemed' => (int) ($meta['points_redeemed'] ?? 0),
            'points_earned' => $pointsEarned,
        ]);

        $order->items()->createMany(array_map(
            static fn (array $line): array => [
                'menu_item_id' => $line['menu_item_id'],
                'quantity' => $line['quantity'],
                'price' => $line['price'],
                'customizations' => $line['customizations'],
            ],
            $lines
        ));

        if ($paymentMethod === 'campus_wallet') {
            $this->wallets->debit(
                $user,
                $total,
                "Order #{$order->reference_no}",
                $order->reference_no,
            );

            $this->ledger->recordOrderCollection($order, null, $user);
        }

        if ($paymentStatus !== Order::PAYMENT_AWAITING) {
            $this->inventory->deductForOrder($order, $user);
            $order->refresh();
        }

        return $order->load('items.menuItem', 'counter');
    }

    /**
     * Resolve promo discount and Bite Points redemption safely inside the checkout transaction.
     *
     * @return array{0: string|null, 1: int, 2: int, 3: int}
     */
    private function resolveIncentives(
        User $user,
        float $subtotalCents,
        ?string $requestedPromo,
        bool $redeemPoints,
    ): array {
        $promoCode = null;
        $promoDiscount = 0;

        if ($requestedPromo !== null && trim($requestedPromo) !== '') {
            $promo = PromoCode::whereRaw('UPPER(code) = ?', [strtoupper(trim($requestedPromo))])->first();
            if ($promo && $promo->isValidForAmount($subtotalCents)) {
                $promoCode = $promo->code;
                $promoDiscount = $promo->calculateDiscount($subtotalCents);
            }
        }

        $pointsRedeemed = 0;
        $pointsDiscount = 0;
        $remaining = max(0, (int) round($subtotalCents) - $promoDiscount);

        if ($redeemPoints && $remaining >= 100) {
            $freshUser = User::whereKey($user->id)->lockForUpdate()->first();
            $availablePoints = (int) ($freshUser->bite_points ?? 0);
            $usableHundreds = min(intdiv($availablePoints, 100), intdiv($remaining, 100));
            if ($usableHundreds > 0) {
                $pointsRedeemed = $usableHundreds * 100;
                $pointsDiscount = $usableHundreds * 100;
            }
        }

        return [$promoCode, $promoDiscount, $pointsRedeemed, $pointsDiscount];
    }

    private function syncUserBitePoints(User $user, int $redeemed, int $earned): void
    {
        if ($redeemed === 0 && $earned === 0) {
            return;
        }

        $current = (int) User::whereKey($user->id)->value('bite_points');
        $updated = max(0, $current - $redeemed) + $earned;
        User::whereKey($user->id)->update(['bite_points' => $updated]);
    }

    /**
     * Guardrail for Counter Cash: prevent unpaid order spam by capping active cash-due orders.
     */
    private function guardActiveCashDueLimit(User $user): void
    {
        $activeUnpaid = Order::query()
            ->where('user_id', $user->id)
            ->where('payment_status', Order::PAYMENT_CASH_DUE)
            ->whereIn('status', [
                OrderStatus::Pending->value,
                OrderStatus::Preparing->value,
                OrderStatus::Ready->value,
            ])
            ->count();

        if ($activeUnpaid >= 2) {
            throw new DomainException('You already have 2 unpaid cash orders at the counter. Please settle them before placing another cash order.');
        }
    }

    /**
     * Move an order to a new status, refusing moves the flow does not allow.
     *
     * @return bool false when the transition is not legal from here
     */
    public function transition(Order $order, OrderStatus $target): bool
    {
        $current = $order->status;

        if (! $current->canTransitionTo($target)) {
            return false;
        }

        // Unpaid KHQR orders cannot enter kitchen prep or complete — only cancel.
        if ($order->isAwaitingPayment() && $target !== OrderStatus::Cancelled) {
            return false;
        }

        // Cash-due orders must be marked paid by counter/admin staff before handover completion.
        if ($order->isCashDue() && $target === OrderStatus::Completed) {
            return false;
        }

        // Cancelling gives the money back. The student was charged when the
        // order was placed, so leaving the charge in place would take their
        // money for food they never received.
        $refund = $target === OrderStatus::Cancelled ? $this->refund($order) : null;

        if ($target === OrderStatus::Cancelled && $order->payment_method === 'counter_cash' && $order->isPaid()) {
            $this->cashSessions->recordOrderCashRefundIfOpen($order, auth()->user());
        }

        $updates = ['status' => $target];
        if ($target === OrderStatus::Cancelled && ! $order->isPaid()) {
            $updates['payment_status'] = Order::PAYMENT_VOID;
        }

        $order->update($updates);

        if ($target === OrderStatus::Cancelled) {
            $this->inventory->handleOrderCancellation($order, $current, auth()->user());
        }

        $this->notifications->notifyOrderTransition(
            $order->fresh('user', 'counter'),
            $target,
            byCustomer: auth()->id() === $order->user_id,
        );

        if ($refund !== null) {
            $order->user?->notify(new WalletTransactionNotification($refund));
        }

        return true;
    }

    /**
     * Return what the order cost, if it was charged and has not been refunded.
     *
     * Both checks matter. An order placed before payments existed has nothing
     * to give back, and a counter who cancels twice must not pay the student
     * twice — the refund carries the order's reference, so the ledger entry it
     * is looking for cannot be there twice.
     */
    private function refund(Order $order): ?WalletTransaction
    {
        if ($order->reference_no === null) {
            return null;
        }

        $charges = WalletTransaction::query()
            ->where('reference', $order->reference_no)
            ->where('type', WalletTransactionType::Debit)
            ->exists();

        if (! $charges) {
            return null;
        }

        $alreadyRefunded = WalletTransaction::query()
            ->where('reference', $order->reference_no)
            ->where('type', WalletTransactionType::Credit)
            ->exists();

        if ($alreadyRefunded) {
            return null;
        }

        $refund = $this->wallets->credit(
            $order->user,
            (float) $order->total_amount,
            "Refund for order #{$order->reference_no}",
            $order->reference_no,
        );

        $this->ledger->recordOrderRefund($order, auth()->user(), $refund->reference);

        return $refund;
    }

    /**
     * Price a basket, in one query.
     *
     * @param  array<int, int>  $quantities
     * @param  array<int|string, array<string, mixed>>  $customizations
     * @return list<array{menu_item_id: int, counter_id: int|null, quantity: int, price: float, subtotal: float, customizations: array<string, mixed>|null}>
     */
    private function resolveLines(array $quantities, array $customizations = []): array
    {
        $menuItems = MenuItem::whereIn('id', array_keys($quantities))->get();

        $lines = [];
        $unavailable = [];

        /** @var MenuItem $menuItem */
        foreach ($menuItems as $menuItem) {
            $quantity = (int) $quantities[$menuItem->id];

            if ($quantity < 1) {
                continue;
            }

            if (! $menuItem->is_available) {
                $unavailable[] = $menuItem->name;

                continue;
            }

            $itemCustom = is_array($customizations[$menuItem->id] ?? null) ? $customizations[$menuItem->id] : null;
            $surcharge = $itemCustom
                ? StudentCartSummary::customizationAddonPrice(
                    (string) ($itemCustom['portion'] ?? 'regular'),
                    is_array($itemCustom['addons'] ?? null) ? $itemCustom['addons'] : [],
                )
                : 0;
            $price = (float) $menuItem->price + $surcharge;

            $lines[] = [
                'menu_item_id' => $menuItem->id,
                'counter_id' => $menuItem->counter_id ? (int) $menuItem->counter_id : null,
                'quantity' => $quantity,
                'price' => $price,
                'subtotal' => round($price * $quantity, 2),
                'customizations' => $itemCustom !== [] ? $itemCustom : null,
            ];
        }

        $this->guardAgainstUnavailable($unavailable);

        if ($lines === []) {
            throw new DomainException('None of the items in your cart are available.');
        }

        return $lines;
    }

    /**
     * Route the order to the primary station owning the ordered items.
     *
     * @param  list<array{menu_item_id: int, counter_id: int|null, quantity: int, price: float, subtotal: float}>  $lines
     */
    private function resolvePrimaryCounterId(array $lines): ?int
    {
        $weights = [];

        foreach ($lines as $line) {
            if ($line['counter_id'] === null) {
                continue;
            }

            $counterId = $line['counter_id'];
            $weights[$counterId] = ($weights[$counterId] ?? 0.0) + $line['subtotal'];
        }

        if ($weights === []) {
            return null;
        }

        arsort($weights);

        return (int) array_key_first($weights);
    }

    /**
     * @param  list<string>  $unavailable
     */
    private function guardAgainstUnavailable(array $unavailable): void
    {
        if ($unavailable === []) {
            return;
        }

        $count = count($unavailable);

        $names = (new Collection($unavailable))->map(
            static fn (string $name): string => "'{$name}'"
        )->implode(', ');

        $verb = $count === 1 ? 'is' : 'are';

        throw new DomainException("{$names} {$verb} currently unavailable.");
    }
}
