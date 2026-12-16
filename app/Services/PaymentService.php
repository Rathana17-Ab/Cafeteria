<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\OrderPlacedNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Coordinates real-world payment settlement across Bakong KHQR and Counter Cash,
 * keeping kitchen visibility and idempotent payment confirmation consistent.
 */
class PaymentService
{
    public function __construct(
        private readonly BakongKhqrService $khqr,
        private readonly NotificationDispatcher $notifications,
        private readonly CashierSessionService $cashSessions,
        private readonly InventoryService $inventory,
        private readonly FinancialLedgerService $ledger,
    ) {}

    /**
     * Create a single dynamic KHQR bill covering one or more split counter orders.
     *
     * @param  Collection<int, Order>  $orders
     */
    public function createKhqrBill(User $user, Collection $orders): Payment
    {
        $totalCents = round((float) $orders->sum('total_amount'), 2);
        $reference = Payment::generateReference();
        $khqrData = $this->khqr->buildDynamicPayload($totalCents, $reference);
        $expiresMinutes = max(2, (int) config('services.bakong.expires_minutes', 10));

        $payment = Payment::create([
            'user_id' => $user->id,
            'method' => Payment::METHOD_KHQR,
            'status' => Payment::STATUS_PENDING,
            'reference' => $reference,
            'amount' => $totalCents,
            'currency' => $khqrData['currency'],
            'khqr_payload' => $khqrData['payload'],
            'khqr_md5' => $khqrData['md5'],
            'expires_at' => now()->addMinutes($expiresMinutes),
        ]);

        Order::whereIn('id', $orders->pluck('id'))->update([
            'payment_id' => $payment->id,
            'payment_status' => Order::PAYMENT_AWAITING,
        ]);

        return $payment->fresh('orders');
    }

    /**
     * Poll the Bakong Open API for a pending KHQR bill and settle if paid.
     *
     * @return array{status: string, message?: string, redirect_url?: string}
     */
    public function syncKhqrPayment(Payment $payment): array
    {
        if ($payment->isPaid()) {
            return [
                'status' => 'paid',
                'redirect_url' => $this->postSettlementUrl($payment),
            ];
        }

        if ($payment->hasExpired()) {
            $this->expirePayment($payment);

            return [
                'status' => 'expired',
                'message' => 'This KHQR code has expired. Please place a new order.',
            ];
        }

        if (! $payment->isPending()) {
            return ['status' => $payment->status];
        }

        $payment->forceFill(['last_checked_at' => now()])->save();

        $check = $this->khqr->checkTransaction($payment);

        if ($check['status'] === 'paid') {
            $this->markKhqrPaid(
                $payment,
                $check['bank_hash'] ?? null,
                $check['payer_account'] ?? null,
            );

            return [
                'status' => 'paid',
                'redirect_url' => $this->postSettlementUrl($payment->fresh('orders')),
            ];
        }

        return [
            'status' => $check['status'],
            'message' => $check['message'] ?? null,
        ];
    }

    /**
     * Atomically mark a KHQR bill as paid and release all linked tickets to the kitchen.
     */
    public function markKhqrPaid(
        Payment $payment,
        ?string $bankHash = null,
        ?string $payerAccount = null,
        ?User $confirmedBy = null,
    ): bool {
        $releasedOrders = DB::transaction(function () use ($payment, $bankHash, $payerAccount, $confirmedBy): Collection {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($locked->isPaid()) {
                return collect();
            }

            if (! $locked->isPending()) {
                return collect();
            }

            $locked->forceFill([
                'status' => Payment::STATUS_PAID,
                'bank_hash' => $bankHash ?: ('SIM-'.$locked->reference),
                'payer_account' => $payerAccount ?: 'Bakong App',
                'confirmed_by' => $confirmedBy?->id,
                'paid_at' => now(),
            ])->save();

            $orders = $locked->orders()->with(['user', 'counter'])->lockForUpdate()->get();

            foreach ($orders as $order) {
                $order->forceFill([
                    'payment_status' => Order::PAYMENT_PAID,
                    'paid_at' => now(),
                ])->save();

                $this->inventory->deductForOrder($order, $confirmedBy);
                $this->ledger->recordOrderCollection($order, $locked, $confirmedBy);
            }

            return $orders;
        });

        foreach ($releasedOrders as $order) {
            $this->notifications->notifyOrderPlaced($order);
            $this->notifications->notifyPaymentSettled($order, 'Bakong KHQR');
        }

        return true;
    }

    /**
     * Confirm cash collection at the counter or admin console for a cash-due order.
     */
    public function confirmCashPayment(Order $order, User $staff): bool
    {
        $settled = DB::transaction(function () use ($order, $staff): bool {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->isPaid()) {
                return false;
            }

            if (! $locked->isCashDue() || $locked->status === OrderStatus::Cancelled) {
                return false;
            }

            $payment = Payment::create([
                'user_id' => $locked->user_id,
                'method' => Payment::METHOD_CASH,
                'status' => Payment::STATUS_PAID,
                'reference' => Payment::generateReference(),
                'amount' => $locked->total_amount,
                'currency' => 'USD',
                'confirmed_by' => $staff->id,
                'paid_at' => now(),
            ]);

            $locked->forceFill([
                'payment_id' => $payment->id,
                'payment_status' => Order::PAYMENT_PAID,
                'paid_at' => now(),
            ])->save();

            $this->cashSessions->recordOrderCashSale($locked, $payment, $staff);
            $this->ledger->recordOrderCollection($locked, $payment, $staff);

            return true;
        });

        if ($settled) {
            $this->notifications->notifyPaymentSettled($order->fresh('user', 'counter'), 'Cash at Counter');
        }

        return $settled || $order->fresh()->isPaid();
    }

    /**
     * Cancel a pending KHQR payment initiated by the student or staff.
     */
    public function cancelPayment(Payment $payment): bool
    {
        return DB::transaction(function () use ($payment): bool {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isPending()) {
                return false;
            }

            $locked->forceFill(['status' => Payment::STATUS_CANCELLED])->save();

            $orders = $locked->orders()->lockForUpdate()->get();
            foreach ($orders as $order) {
                $order->forceFill([
                    'payment_status' => Order::PAYMENT_VOID,
                    'status' => OrderStatus::Cancelled,
                ])->save();
            }

            return true;
        });
    }

    /**
     * Expire a single overdue pending KHQR bill and cancel its unreleased tickets.
     */
    public function expirePayment(Payment $payment): bool
    {
        $expiredOrders = DB::transaction(function () use ($payment): Collection {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isPending()) {
                return collect();
            }

            $locked->forceFill(['status' => Payment::STATUS_EXPIRED])->save();

            $orders = $locked->orders()->lockForUpdate()->get();
            foreach ($orders as $order) {
                if ($order->isAwaitingPayment()) {
                    $order->forceFill([
                        'payment_status' => Order::PAYMENT_EXPIRED,
                        'status' => OrderStatus::Cancelled,
                    ])->save();
                }
            }

            return $orders;
        });

        foreach ($expiredOrders as $order) {
            $this->notifications->notifyPaymentExpired($order);
        }

        return $expiredOrders->isNotEmpty();
    }

    /**
     * Batch-expire all overdue pending KHQR bills.
     */
    public function expireOverduePayments(): int
    {
        $overdue = Payment::query()
            ->where('status', Payment::STATUS_PENDING)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->get();

        $count = 0;
        foreach ($overdue as $payment) {
            if ($this->expirePayment($payment)) {
                $count++;
            }
        }

        return $count;
    }

    public function postSettlementUrl(Payment $payment): string
    {
        $orders = $payment->orders;

        if ($orders->count() === 1) {
            return route('orders.show', $orders->first());
        }

        return route('orders.index');
    }
}
