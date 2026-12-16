<?php

namespace App\Services;

use App\Enums\SettlementStatus;
use App\Enums\SupplierPaymentMethod;
use App\Models\Counter;
use App\Models\CounterSettlement;
use App\Models\SettlementPayment;
use App\Models\User;
use App\Models\Vendor;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Generates period-locked vendor settlement statements, prevents duplicate overlapping
 * settlements, and records settlement payouts/collections atomically.
 */
class SettlementService
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly FinancialSummaryService $summaries,
        private readonly FinancialLedgerService $ledger,
    ) {}

    public function generateSettlement(
        Counter $counter,
        CarbonImmutable $from,
        CarbonImmutable $to,
        User $actor,
        ?int $fixedRentOverrideCents = null,
        int $adjustmentsCents = 0,
        ?string $notes = null,
        bool $finalizeImmediately = false,
    ): CounterSettlement {
        if (! $counter->isVendorOperated() || $counter->vendor_id === null) {
            throw new DomainException('Settlements can only be generated for vendor-operated counters.');
        }

        if ($to->lt($from)) {
            throw new DomainException('Settlement end date must be on or after start date.');
        }

        return DB::transaction(function () use (
            $counter,
            $from,
            $to,
            $actor,
            $fixedRentOverrideCents,
            $adjustmentsCents,
            $notes,
            $finalizeImmediately,
        ): CounterSettlement {
            $lockedCounter = Counter::query()->whereKey($counter->id)->lockForUpdate()->firstOrFail();

            $overlap = CounterSettlement::query()
                ->where('counter_id', $lockedCounter->id)
                ->where('status', '!=', SettlementStatus::Void->value)
                ->whereDate('period_start', '<=', $to->toDateString())
                ->whereDate('period_end', '>=', $from->toDateString())
                ->exists();

            if ($overlap) {
                throw new DomainException('A non-void settlement already exists overlapping this date range.');
            }

            $summary = $this->summaries->summarizeCounter($lockedCounter, $from, $to, $fixedRentOverrideCents);
            $netSettlement = $summary['platform_collected_cents']
                - ($summary['commission_cents'] + $summary['fixed_rent_cents'])
                + $adjustmentsCents;

            $status = $finalizeImmediately
                ? ($netSettlement === 0 ? SettlementStatus::Settled : SettlementStatus::Finalized)
                : SettlementStatus::Draft;

            return CounterSettlement::create([
                'settlement_code' => $this->inventory->nextSequentialCode(CounterSettlement::class, 'settlement_code', 'SET', 4),
                'counter_id' => $lockedCounter->id,
                'vendor_id' => $lockedCounter->vendor_id,
                'business_agreement_id' => $summary['governing_agreement_id'],
                'period_start' => $from->toDateString(),
                'period_end' => $to->toDateString(),
                'status' => $status,
                'gross_sales_amount' => $summary['gross_sales_cents'],
                'discounts_amount' => $summary['discounts_cents'],
                'refunds_amount' => $summary['refunds_cents'],
                'net_sales_amount' => $summary['net_sales_cents'],
                'wallet_collected_amount' => $summary['wallet_collected_cents'],
                'khqr_real_collected_amount' => $summary['khqr_real_collected_cents'],
                'khqr_sandbox_collected_amount' => $summary['khqr_sandbox_collected_cents'],
                'cash_collected_amount' => $summary['cash_collected_cents'],
                'cogs_amount' => $summary['cogs_cents'],
                'operating_expenses_amount' => $summary['operating_expenses_cents'],
                'commission_amount' => $summary['commission_cents'],
                'fixed_rent_amount' => $summary['fixed_rent_cents'],
                'adjustments_amount' => $adjustmentsCents,
                'net_settlement_amount' => $netSettlement,
                'amount_settled' => 0,
                'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
                'generated_by' => $actor->id,
                'finalized_by' => $finalizeImmediately ? $actor->id : null,
                'finalized_at' => $finalizeImmediately ? now() : null,
            ]);
        });
    }

    public function finalize(CounterSettlement $settlement, User $approver): CounterSettlement
    {
        return DB::transaction(function () use ($settlement, $approver): CounterSettlement {
            $locked = CounterSettlement::query()->whereKey($settlement->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== SettlementStatus::Draft) {
                throw new DomainException('Only draft settlements can be finalized.');
            }

            $locked->update([
                'status' => $locked->net_settlement_amount === 0
                    ? SettlementStatus::Settled
                    : SettlementStatus::Finalized,
                'finalized_by' => $approver->id,
                'finalized_at' => now(),
            ]);

            return $locked->fresh(['counter', 'vendor', 'agreement', 'payments']) ?? $locked;
        });
    }

    public function void(CounterSettlement $settlement, string $reason): CounterSettlement
    {
        return DB::transaction(function () use ($settlement, $reason): CounterSettlement {
            $locked = CounterSettlement::query()->whereKey($settlement->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === SettlementStatus::Void) {
                throw new DomainException('This settlement has already been voided.');
            }

            if ($locked->amount_settled > 0) {
                throw new DomainException('Cannot void a settlement after payments have already been posted.');
            }

            $note = trim($reason) !== ''
                ? trim(($locked->notes ? $locked->notes.' | ' : '').'Voided: '.trim($reason))
                : $locked->notes;

            $locked->update([
                'status' => SettlementStatus::Void,
                'notes' => $note !== null ? mb_substr($note, 0, 500) : null,
            ]);

            return $locked->fresh() ?? $locked;
        });
    }

    public function recordPayment(
        CounterSettlement $settlement,
        int $amountCents,
        SupplierPaymentMethod $method,
        User $actor,
        ?string $referenceNo = null,
        ?string $notes = null,
    ): SettlementPayment {
        if ($amountCents <= 0) {
            throw new DomainException('Settlement payment amount must be greater than zero.');
        }

        return DB::transaction(function () use ($settlement, $amountCents, $method, $actor, $referenceNo, $notes): SettlementPayment {
            $locked = CounterSettlement::query()->whereKey($settlement->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [
                SettlementStatus::Finalized,
                SettlementStatus::PartiallySettled,
            ], true)) {
                throw new DomainException('Payments can only be recorded against finalized or partially settled statements.');
            }

            $direction = $locked->expectedDirection();
            if ($direction === null) {
                throw new DomainException('This settlement has a zero net balance and does not require payment.');
            }

            $remaining = $locked->remainingSettlementBalanceCents();
            if ($amountCents > $remaining) {
                throw new DomainException("Settlement payment exceeds remaining balance ({$remaining} cents).");
            }

            $payment = SettlementPayment::create([
                'payment_code' => $this->inventory->nextSequentialCode(SettlementPayment::class, 'payment_code', 'SETPAY', 4),
                'counter_settlement_id' => $locked->id,
                'counter_id' => $locked->counter_id,
                'vendor_id' => $locked->vendor_id,
                'direction' => $direction,
                'amount' => $amountCents,
                'payment_method' => $method,
                'reference_no' => $referenceNo !== null && trim($referenceNo) !== '' ? trim($referenceNo) : null,
                'paid_at' => now(),
                'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
                'recorded_by' => $actor->id,
            ]);

            $newSettled = $locked->amount_settled + $amountCents;
            $locked->update([
                'amount_settled' => $newSettled,
                'status' => $newSettled >= abs($locked->net_settlement_amount)
                    ? SettlementStatus::Settled
                    : SettlementStatus::PartiallySettled,
            ]);

            $this->ledger->recordSettlementPayment($locked, $payment, $actor);

            return $payment->fresh(['settlement', 'counter', 'vendor']) ?? $payment;
        });
    }

    /**
     * @return array{payable_to_vendor_cents: int, receivable_from_vendor_cents: int, net_balance_cents: int}
     */
    public function outstandingBalanceForVendor(Vendor $vendor): array
    {
        $open = CounterSettlement::query()
            ->where('vendor_id', $vendor->id)
            ->whereIn('status', [
                SettlementStatus::Finalized->value,
                SettlementStatus::PartiallySettled->value,
            ])
            ->get();

        $payable = 0;
        $receivable = 0;

        foreach ($open as $settlement) {
            $remaining = $settlement->remainingSettlementBalanceCents();
            if ($settlement->isPayableToVendor()) {
                $payable += $remaining;
            } elseif ($settlement->isReceivableFromVendor()) {
                $receivable += $remaining;
            }
        }

        return [
            'payable_to_vendor_cents' => $payable,
            'receivable_from_vendor_cents' => $receivable,
            'net_balance_cents' => $payable - $receivable,
        ];
    }
}
