<?php

namespace App\Services;

use App\Enums\CashierSessionStatus;
use App\Enums\CashMovementType;
use App\Enums\CounterOwnershipType;
use App\Models\CashierSession;
use App\Models\CashMovement;
use App\Models\Counter;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Manages counter-level physical cash drawer sessions, cash inflows/outflows,
 * end-of-shift reconciliation, discrepancy tracking, and manager approval.
 *
 * Intentionally excludes Bakong KHQR and Campus Wallet transactions.
 */
class CashierSessionService
{
    /**
     * Open a new cashier shift for a counter (supports multiple sequential shifts per day).
     */
    public function openSession(
        Counter $counter,
        User $actor,
        int $openingCashCents,
        string $shiftLabel = 'Standard Shift',
        ?CarbonInterface $businessDate = null,
        ?string $notes = null,
    ): CashierSession {
        if ($openingCashCents < 0) {
            throw new DomainException('Opening cash count cannot be negative.');
        }

        $cleanShift = trim($shiftLabel) !== '' ? trim($shiftLabel) : 'Standard Shift';
        $date = ($businessDate ?? now())->toDateString();

        return DB::transaction(function () use ($counter, $actor, $openingCashCents, $cleanShift, $date, $notes): CashierSession {
            $lockedCounter = Counter::query()->whereKey($counter->id)->lockForUpdate()->firstOrFail();

            $hasOpen = CashierSession::query()
                ->where('counter_id', $lockedCounter->id)
                ->where('status', CashierSessionStatus::Open->value)
                ->lockForUpdate()
                ->exists();

            if ($hasOpen) {
                throw new DomainException('An open cashier session already exists for this counter. Close it before opening a new shift.');
            }

            $ownershipType = $lockedCounter->ownership_type ?? CounterOwnershipType::UniversityOwned;

            return CashierSession::create([
                'session_code' => $this->generateSequentialCode(),
                'counter_id' => $lockedCounter->id,
                'ownership_type' => $ownershipType,
                'vendor_id' => $ownershipType === CounterOwnershipType::VendorOperated ? $lockedCounter->vendor_id : null,
                'opened_by' => $actor->id,
                'shift_label' => $cleanShift,
                'business_date' => $date,
                'status' => CashierSessionStatus::Open,
                'opening_cash' => $openingCashCents,
                'cash_sales' => 0,
                'cash_refunds' => 0,
                'cash_paid_in' => 0,
                'cash_paid_out' => 0,
                'expected_cash' => $openingCashCents,
                'opening_notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
                'opened_at' => now(),
            ]);
        });
    }

    /**
     * Record a manual paid-in, paid-out, or cash refund movement inside an open session.
     */
    public function recordManualMovement(
        CashierSession $session,
        User $actor,
        CashMovementType $type,
        int $amountCents,
        string $reason,
        ?Order $order = null,
        ?string $reference = null,
        ?string $notes = null,
    ): CashMovement {
        if ($type === CashMovementType::Sale) {
            throw new DomainException('Cash sales must be recorded through counter order payment confirmation.');
        }

        if ($amountCents <= 0) {
            throw new DomainException('Cash movement amount must be greater than zero.');
        }

        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new DomainException('A reason is required for every cash drawer movement.');
        }

        return DB::transaction(function () use ($session, $actor, $type, $amountCents, $trimmedReason, $order, $reference, $notes): CashMovement {
            $lockedSession = CashierSession::query()->whereKey($session->id)->lockForUpdate()->firstOrFail();

            if (! $lockedSession->isOpen()) {
                throw new DomainException('Cash movements can only be recorded in an open cashier session.');
            }

            if ($order !== null) {
                if ($order->counter_id !== $lockedSession->counter_id) {
                    throw new DomainException('Selected order does not belong to this counter.');
                }

                if ($type === CashMovementType::Refund) {
                    if ($order->payment_method !== 'counter_cash' || ! $order->isPaid()) {
                        throw new DomainException('Cash refunds can only be recorded for paid counter cash orders.');
                    }

                    $alreadyRefunded = (int) round((float) CashMovement::query()
                        ->where('order_id', $order->id)
                        ->where('type', CashMovementType::Refund->value)
                        ->sum('amount'));

                    if ($alreadyRefunded + $amountCents > (int) round((float) $order->total_amount)) {
                        throw new DomainException('Total cash refunds for this order cannot exceed the collected cash amount.');
                    }
                }
            }

            $movement = CashMovement::create([
                'cashier_session_id' => $lockedSession->id,
                'counter_id' => $lockedSession->counter_id,
                'order_id' => $order?->id,
                'payment_id' => $order?->payment_id,
                'recorded_by' => $actor->id,
                'type' => $type,
                'amount' => $amountCents,
                'signed_amount' => $type->sign() * $amountCents,
                'reference' => $reference !== null && trim($reference) !== '' ? trim($reference) : $order?->reference_no,
                'reason' => $trimmedReason,
                'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
                'occurred_at' => now(),
            ]);

            $this->syncSessionTotals($lockedSession);

            return $movement;
        });
    }

    /**
     * Automatically log a cash sale into the counter's active open session (if one is open).
     * Never records KHQR or Campus Wallet settlements.
     */
    public function recordOrderCashSale(Order $order, Payment $payment, User $staff): ?CashMovement
    {
        if ($order->counter_id === null || $order->payment_method !== 'counter_cash' || $payment->method !== Payment::METHOD_CASH) {
            return null;
        }

        return DB::transaction(function () use ($order, $payment, $staff): ?CashMovement {
            $openSession = CashierSession::query()
                ->where('counter_id', $order->counter_id)
                ->where('status', CashierSessionStatus::Open->value)
                ->lockForUpdate()
                ->first();

            if ($openSession === null) {
                return null;
            }

            $existing = CashMovement::query()
                ->where('payment_id', $payment->id)
                ->where('type', CashMovementType::Sale->value)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $amountCents = max(0, (int) round((float) $order->total_amount));
            if ($amountCents === 0) {
                return null;
            }

            $movement = CashMovement::create([
                'cashier_session_id' => $openSession->id,
                'counter_id' => $openSession->counter_id,
                'order_id' => $order->id,
                'payment_id' => $payment->id,
                'recorded_by' => $staff->id,
                'type' => CashMovementType::Sale,
                'amount' => $amountCents,
                'signed_amount' => $amountCents,
                'reference' => $order->reference_no,
                'reason' => "Cash payment collected for #{$order->reference_no}",
                'occurred_at' => now(),
            ]);

            $this->syncSessionTotals($openSession);

            return $movement;
        });
    }

    /**
     * Automatically log a cash refund when a cash-paid order is cancelled during an open session.
     */
    public function recordOrderCashRefundIfOpen(
        Order $order,
        ?User $actor = null,
        string $reason = 'Order cancelled after cash payment',
    ): ?CashMovement {
        if ($order->counter_id === null || $order->payment_method !== 'counter_cash' || ! $order->isPaid()) {
            return null;
        }

        return DB::transaction(function () use ($order, $actor, $reason): ?CashMovement {
            $openSession = CashierSession::query()
                ->where('counter_id', $order->counter_id)
                ->where('status', CashierSessionStatus::Open->value)
                ->lockForUpdate()
                ->first();

            if ($openSession === null) {
                return null;
            }

            $existing = CashMovement::query()
                ->where('order_id', $order->id)
                ->where('type', CashMovementType::Refund->value)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $amountCents = max(0, (int) round((float) $order->total_amount));
            if ($amountCents === 0) {
                return null;
            }

            $movement = CashMovement::create([
                'cashier_session_id' => $openSession->id,
                'counter_id' => $openSession->counter_id,
                'order_id' => $order->id,
                'payment_id' => $order->payment_id,
                'recorded_by' => $actor?->id,
                'type' => CashMovementType::Refund,
                'amount' => $amountCents,
                'signed_amount' => -$amountCents,
                'reference' => $order->reference_no,
                'reason' => $reason,
                'occurred_at' => now(),
            ]);

            $this->syncSessionTotals($openSession);

            return $movement;
        });
    }

    /**
     * Close an open cashier session, compute expected cash, shortage/overage discrepancy,
     * and enforce explanation when actual cash differs from expected cash.
     */
    public function closeSession(
        CashierSession $session,
        User $closer,
        int $actualCashCents,
        ?string $discrepancyExplanation = null,
        ?string $closingNotes = null,
    ): CashierSession {
        if ($actualCashCents < 0) {
            throw new DomainException('Actual cash count cannot be negative.');
        }

        return DB::transaction(function () use ($session, $closer, $actualCashCents, $discrepancyExplanation, $closingNotes): CashierSession {
            $locked = CashierSession::query()->whereKey($session->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isOpen()) {
                throw new DomainException('Only an open cashier session can be closed.');
            }

            $locked = $this->syncSessionTotals($locked);
            $expectedCents = (int) round((float) $locked->expected_cash);
            $discrepancyCents = $actualCashCents - $expectedCents;
            $explanation = $discrepancyExplanation !== null && trim($discrepancyExplanation) !== ''
                ? trim($discrepancyExplanation)
                : null;

            if ($discrepancyCents !== 0 && $explanation === null) {
                throw new DomainException('Please provide an explanation for the cash shortage or overage.');
            }

            $locked->update([
                'actual_cash' => $actualCashCents,
                'discrepancy_amount' => $discrepancyCents,
                'discrepancy_explanation' => $explanation,
                'closing_notes' => $closingNotes !== null && trim($closingNotes) !== '' ? trim($closingNotes) : null,
                'closed_by' => $closer->id,
                'closed_at' => now(),
                'status' => $discrepancyCents === 0 ? CashierSessionStatus::Closed : CashierSessionStatus::Flagged,
            ]);

            return $locked->fresh(['counter', 'opener', 'closer', 'approver']) ?? $locked;
        });
    }

    /**
     * Approve a closed/flagged cashier session (Counter Admin, Vendor Owner/Manager, or Super Admin).
     */
    public function approveSession(
        CashierSession $session,
        User $approver,
        ?string $approvalNotes = null,
    ): CashierSession {
        return DB::transaction(function () use ($session, $approver, $approvalNotes): CashierSession {
            $locked = CashierSession::query()->whereKey($session->id)->lockForUpdate()->firstOrFail();
            $counter = $locked->counter;

            if (! $approver->isCounterAdmin($counter)) {
                throw new DomainException('Only counter managers or administrators can approve cashier sessions.');
            }

            if (! $locked->isClosed()) {
                throw new DomainException('Only closed cashier sessions can be approved.');
            }

            if (($locked->discrepancyCents() ?? 0) !== 0 && blank($locked->discrepancy_explanation)) {
                throw new DomainException('Cannot approve a discrepant session without an explanation.');
            }

            $locked->update([
                'status' => CashierSessionStatus::Approved,
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'approval_notes' => $approvalNotes !== null && trim($approvalNotes) !== '' ? trim($approvalNotes) : null,
            ]);

            return $locked->fresh(['counter', 'opener', 'closer', 'approver']) ?? $locked;
        });
    }

    public function syncSessionTotals(CashierSession $session): CashierSession
    {
        $totals = CashMovement::query()
            ->where('cashier_session_id', $session->id)
            ->selectRaw('type, COALESCE(SUM(amount), 0) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        $sales = (int) round((float) ($totals[CashMovementType::Sale->value] ?? 0));
        $refunds = (int) round((float) ($totals[CashMovementType::Refund->value] ?? 0));
        $paidIn = (int) round((float) ($totals[CashMovementType::PaidIn->value] ?? 0));
        $paidOut = (int) round((float) ($totals[CashMovementType::PaidOut->value] ?? 0));

        $opening = (int) round((float) $session->opening_cash);
        $expected = $opening + $sales + $paidIn - $refunds - $paidOut;

        $session->update([
            'cash_sales' => $sales,
            'cash_refunds' => $refunds,
            'cash_paid_in' => $paidIn,
            'cash_paid_out' => $paidOut,
            'expected_cash' => $expected,
        ]);

        return $session->fresh() ?? $session;
    }

    public function generateSequentialCode(?CarbonInterface $at = null): string
    {
        $year = ($at ?? now())->format('Y');
        $prefix = "CSH-{$year}-";

        $codes = CashierSession::query()
            ->where('session_code', 'like', "{$prefix}%")
            ->pluck('session_code');

        $maxNumber = 0;
        foreach ($codes as $code) {
            if (is_string($code) && preg_match('/^CSH-\d{4}-(\d+)$/', $code, $matches) === 1) {
                $maxNumber = max($maxNumber, (int) $matches[1]);
            }
        }

        $nextNumber = $maxNumber + 1;

        do {
            $candidate = $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $nextNumber++;
        } while (CashierSession::where('session_code', $candidate)->exists());

        return $candidate;
    }
}
