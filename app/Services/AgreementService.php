<?php

namespace App\Services;

use App\Enums\AgreementStatus;
use App\Enums\CommissionType;
use App\Enums\RentCycle;
use App\Models\BusinessAgreement;
use App\Models\BusinessAgreementLog;
use App\Models\Counter;
use App\Models\User;
use App\Models\Vendor;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Manages vendor concession agreements, sequential contract codes, non-overlapping
 * approval/activation windows, immutable audit logs, and rent/commission calculations.
 */
class AgreementService
{
    /**
     * Create a new agreement in draft status so it cannot bypass formal approval.
     *
     * @param  array<string, mixed>  $data
     */
    public function createDraft(
        Counter $counter,
        Vendor $vendor,
        array $data,
        ?User $actor = null,
        ?string $ipAddress = null,
    ): BusinessAgreement {
        return DB::transaction(function () use ($counter, $vendor, $data, $actor, $ipAddress): BusinessAgreement {
            $lockedCounter = Counter::query()->whereKey($counter->id)->lockForUpdate()->firstOrFail();

            if (! $lockedCounter->isVendorOperated() || $lockedCounter->vendor_id !== $vendor->id) {
                throw new DomainException('Business agreements can only be created for counters operated by the selected vendor.');
            }

            $agreement = BusinessAgreement::create([
                'agreement_code' => $this->generateSequentialCode(),
                'counter_id' => $lockedCounter->id,
                'vendor_id' => $vendor->id,
                'title' => trim((string) ($data['title'] ?? '')),
                'effective_from' => $data['effective_from'],
                'effective_to' => $data['effective_to'] ?? null,
                'fixed_rent_amount' => $data['fixed_rent_amount'] ?? 0,
                'rent_cycle' => $data['rent_cycle'] ?? RentCycle::Monthly,
                'commission_type' => $data['commission_type'] ?? CommissionType::None,
                'commission_rate_bps' => (int) ($data['commission_rate_bps'] ?? 0),
                'commission_fixed_amount' => $data['commission_fixed_amount'] ?? 0,
                'status' => AgreementStatus::Draft,
                'terms_summary' => $data['terms_summary'] ?? null,
                'created_by' => $actor?->id,
            ]);

            $this->recordLog(
                agreement: $agreement,
                action: 'created',
                actor: $actor,
                previousStatus: null,
                oldValues: null,
                newValues: $this->snapshotTerms($agreement),
                notes: isset($data['notes']) ? (string) $data['notes'] : null,
                ipAddress: $ipAddress,
            );

            return $agreement->fresh(['counter', 'vendor', 'logs']) ?? $agreement;
        });
    }

    /**
     * Update commercial terms on a draft agreement; active/historical agreements cannot be edited in place.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateDraft(
        BusinessAgreement $agreement,
        array $data,
        ?User $actor = null,
        ?string $ipAddress = null,
    ): BusinessAgreement {
        return DB::transaction(function () use ($agreement, $data, $actor, $ipAddress): BusinessAgreement {
            $locked = BusinessAgreement::query()->whereKey($agreement->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== AgreementStatus::Draft) {
                throw new DomainException('Only draft agreements can be modified. Create a new agreement or renewal instead.');
            }

            $oldSnapshot = $this->snapshotTerms($locked);

            $editable = [
                'title',
                'effective_from',
                'effective_to',
                'fixed_rent_amount',
                'rent_cycle',
                'commission_type',
                'commission_rate_bps',
                'commission_fixed_amount',
                'terms_summary',
            ];

            $updates = array_intersect_key($data, array_flip($editable));
            if (array_key_exists('title', $updates)) {
                $updates['title'] = trim((string) $updates['title']);
            }

            $locked->update($updates);
            $newSnapshot = $this->snapshotTerms($locked->fresh() ?? $locked);

            $this->recordLog(
                agreement: $locked,
                action: 'updated',
                actor: $actor,
                previousStatus: AgreementStatus::Draft,
                oldValues: $oldSnapshot,
                newValues: $newSnapshot,
                notes: isset($data['notes']) ? (string) $data['notes'] : null,
                ipAddress: $ipAddress,
            );

            return $locked->fresh(['counter', 'vendor', 'logs']) ?? $locked;
        });
    }

    /**
     * Submit a draft agreement for administrative approval.
     */
    public function submitForApproval(
        BusinessAgreement $agreement,
        ?User $actor = null,
        ?string $notes = null,
        ?string $ipAddress = null,
    ): BusinessAgreement {
        return DB::transaction(function () use ($agreement, $actor, $notes, $ipAddress): BusinessAgreement {
            $locked = BusinessAgreement::query()->whereKey($agreement->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== AgreementStatus::Draft) {
                throw new DomainException('Only draft agreements can be submitted for approval.');
            }

            $locked->update(['status' => AgreementStatus::PendingApproval]);

            $this->recordLog(
                agreement: $locked,
                action: 'submitted',
                actor: $actor,
                previousStatus: AgreementStatus::Draft,
                notes: $notes,
                ipAddress: $ipAddress,
            );

            return $locked->fresh(['counter', 'vendor', 'logs']) ?? $locked;
        });
    }

    /**
     * Approve and activate a draft or pending agreement while preventing overlapping active windows
     * (unless explicit supersession is requested for replacement/renewal).
     */
    public function approveAndActivate(
        BusinessAgreement $agreement,
        User $approver,
        ?string $notes = null,
        bool $supersedeOverlapping = false,
        ?string $ipAddress = null,
    ): BusinessAgreement {
        return DB::transaction(function () use ($agreement, $approver, $notes, $supersedeOverlapping, $ipAddress): BusinessAgreement {
            $locked = BusinessAgreement::query()->whereKey($agreement->id)->lockForUpdate()->firstOrFail();
            $previousStatus = $locked->status;

            if (! in_array($previousStatus, [AgreementStatus::Draft, AgreementStatus::PendingApproval], true)) {
                throw new DomainException('Only draft or pending-approval agreements can be activated.');
            }

            $counter = Counter::query()->whereKey($locked->counter_id)->lockForUpdate()->firstOrFail();
            if (! $counter->isVendorOperated() || $counter->vendor_id !== $locked->vendor_id) {
                throw new DomainException('The counter ownership must match this vendor before the agreement can be activated.');
            }

            $overlapping = BusinessAgreement::query()
                ->where('counter_id', $locked->counter_id)
                ->where('status', AgreementStatus::Active->value)
                ->whereKeyNot($locked->id)
                ->overlappingDates($locked->effective_from, $locked->effective_to)
                ->lockForUpdate()
                ->get();

            if ($overlapping->isNotEmpty()) {
                if (! $supersedeOverlapping) {
                    throw new DomainException('An active business agreement already exists for this counter during the selected date range.');
                }

                foreach ($overlapping as $existing) {
                    $existing->update([
                        'status' => AgreementStatus::Terminated,
                        'terminated_by' => $approver->id,
                        'terminated_at' => now(),
                        'termination_reason' => "Superseded by {$locked->agreement_code}",
                        'superseded_by_id' => $locked->id,
                    ]);

                    $this->recordLog(
                        agreement: $existing,
                        action: 'superseded',
                        actor: $approver,
                        previousStatus: AgreementStatus::Active,
                        notes: "Superseded by {$locked->agreement_code}",
                        ipAddress: $ipAddress,
                    );
                }
            }

            $locked->update([
                'status' => AgreementStatus::Active,
                'approved_by' => $approver->id,
                'approved_at' => now(),
            ]);

            $this->recordLog(
                agreement: $locked,
                action: 'approved_activated',
                actor: $approver,
                previousStatus: $previousStatus,
                newValues: $this->snapshotTerms($locked),
                notes: $notes,
                ipAddress: $ipAddress,
            );

            return $locked->fresh(['counter', 'vendor', 'logs']) ?? $locked;
        });
    }

    /**
     * Create a renewal agreement based on an existing contract and optionally activate it immediately
     * (atomically superseding overlapping active agreements if needed).
     *
     * @param  array<string, mixed>  $data
     */
    public function renew(
        BusinessAgreement $previous,
        array $data,
        User $actor,
        bool $activateImmediately = false,
        ?string $ipAddress = null,
    ): BusinessAgreement {
        return DB::transaction(function () use ($previous, $data, $actor, $activateImmediately, $ipAddress): BusinessAgreement {
            $counter = $previous->counter()->firstOrFail();
            $vendor = $previous->vendor()->firstOrFail();

            $merged = array_merge([
                'title' => $previous->title,
                'fixed_rent_amount' => $previous->fixed_rent_amount,
                'rent_cycle' => $previous->rent_cycle,
                'commission_type' => $previous->commission_type,
                'commission_rate_bps' => $previous->commission_rate_bps,
                'commission_fixed_amount' => $previous->commission_fixed_amount,
                'terms_summary' => $previous->terms_summary,
                'notes' => "Renewal of {$previous->agreement_code}",
            ], $data);

            $renewal = $this->createDraft($counter, $vendor, $merged, $actor, $ipAddress);

            if ($activateImmediately) {
                return $this->approveAndActivate(
                    agreement: $renewal,
                    approver: $actor,
                    notes: $merged['notes'] ?? null,
                    supersedeOverlapping: true,
                    ipAddress: $ipAddress,
                );
            }

            return $renewal;
        });
    }

    /**
     * Terminate a draft, pending, or active agreement with a required audit reason.
     */
    public function terminate(
        BusinessAgreement $agreement,
        User $actor,
        string $reason,
        ?string $ipAddress = null,
    ): BusinessAgreement {
        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new DomainException('A termination reason is required.');
        }

        return DB::transaction(function () use ($agreement, $actor, $trimmedReason, $ipAddress): BusinessAgreement {
            $locked = BusinessAgreement::query()->whereKey($agreement->id)->lockForUpdate()->firstOrFail();
            $previousStatus = $locked->status;

            if (in_array($previousStatus, [AgreementStatus::Terminated, AgreementStatus::Expired], true)) {
                throw new DomainException('This agreement is already terminated or expired.');
            }

            $locked->update([
                'status' => AgreementStatus::Terminated,
                'terminated_by' => $actor->id,
                'terminated_at' => now(),
                'termination_reason' => $trimmedReason,
            ]);

            $this->recordLog(
                agreement: $locked,
                action: 'terminated',
                actor: $actor,
                previousStatus: $previousStatus,
                notes: $trimmedReason,
                ipAddress: $ipAddress,
            );

            return $locked->fresh(['counter', 'vendor', 'logs']) ?? $locked;
        });
    }

    /**
     * Mark active agreements whose effective_to date has passed as expired and log each transition.
     */
    public function expireOverdueAgreements(?CarbonInterface $asOf = null): int
    {
        $cutoffDate = ($asOf ?? now())->toDateString();

        return DB::transaction(function () use ($cutoffDate): int {
            $overdue = BusinessAgreement::query()
                ->where('status', AgreementStatus::Active->value)
                ->whereNotNull('effective_to')
                ->whereDate('effective_to', '<', $cutoffDate)
                ->lockForUpdate()
                ->get();

            foreach ($overdue as $agreement) {
                $agreement->update(['status' => AgreementStatus::Expired]);

                $this->recordLog(
                    agreement: $agreement,
                    action: 'expired',
                    actor: null,
                    previousStatus: AgreementStatus::Active,
                    notes: "Expired automatically after {$agreement->effective_to?->toDateString()}",
                );
            }

            return $overdue->count();
        });
    }

    /**
     * Resolve the active agreement governing a counter on a specific date, if vendor-operated.
     */
    public function resolveEffectiveAgreement(Counter $counter, ?CarbonInterface $at = null): ?BusinessAgreement
    {
        if (! $counter->isVendorOperated()) {
            return null;
        }

        return $counter->effectiveAgreementForDate($at);
    }

    /**
     * Compute minor-unit (cents) university obligations from agreement terms without double-counting vendor sales.
     *
     * @return array{fixed_rent_cents: int, percentage_commission_cents: int, fixed_commission_cents: int, total_commission_cents: int, total_university_obligation_cents: int}
     */
    public function calculateObligation(
        BusinessAgreement $agreement,
        int $netSalesCents,
        int $completedOrdersCount,
    ): array {
        $safeSales = max(0, $netSalesCents);
        $safeOrders = max(0, $completedOrdersCount);

        $fixedRentCents = $agreement->rent_cycle === RentCycle::None
            ? 0
            : (int) round((float) $agreement->fixed_rent_amount);

        $percentageCommissionCents = in_array($agreement->commission_type, [CommissionType::Percentage, CommissionType::Hybrid], true)
            ? (int) round(($safeSales * $agreement->commission_rate_bps) / 10000)
            : 0;

        $fixedCommissionCents = in_array($agreement->commission_type, [CommissionType::FixedPerOrder, CommissionType::Hybrid], true)
            ? $safeOrders * (int) round((float) $agreement->commission_fixed_amount)
            : 0;

        $totalCommissionCents = $percentageCommissionCents + $fixedCommissionCents;

        return [
            'fixed_rent_cents' => $fixedRentCents,
            'percentage_commission_cents' => $percentageCommissionCents,
            'fixed_commission_cents' => $fixedCommissionCents,
            'total_commission_cents' => $totalCommissionCents,
            'total_university_obligation_cents' => $fixedRentCents + $totalCommissionCents,
        ];
    }

    public function generateSequentialCode(?CarbonInterface $at = null): string
    {
        $year = ($at ?? now())->format('Y');
        $prefix = "AGR-{$year}-";

        $codes = BusinessAgreement::query()
            ->where('agreement_code', 'like', "{$prefix}%")
            ->pluck('agreement_code');

        $maxNumber = 0;
        foreach ($codes as $code) {
            if (is_string($code) && preg_match('/^AGR-\d{4}-(\d+)$/', $code, $matches) === 1) {
                $maxNumber = max($maxNumber, (int) $matches[1]);
            }
        }

        $nextNumber = $maxNumber + 1;

        do {
            $candidate = $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $nextNumber++;
        } while (BusinessAgreement::where('agreement_code', $candidate)->exists());

        return $candidate;
    }

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    private function recordLog(
        BusinessAgreement $agreement,
        string $action,
        ?User $actor,
        ?AgreementStatus $previousStatus,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $notes = null,
        ?string $ipAddress = null,
    ): BusinessAgreementLog {
        return BusinessAgreementLog::create([
            'business_agreement_id' => $agreement->id,
            'actor_id' => $actor?->id,
            'action' => $action,
            'previous_status' => $previousStatus?->value,
            'new_status' => $agreement->status->value,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'notes' => $notes,
            'ip_address' => $ipAddress,
        ]);
    }

    /** @return array<string, mixed> */
    private function snapshotTerms(BusinessAgreement $agreement): array
    {
        return [
            'title' => $agreement->title,
            'effective_from' => $agreement->effective_from->toDateString(),
            'effective_to' => $agreement->effective_to?->toDateString(),
            'fixed_rent_amount' => (string) $agreement->fixed_rent_amount,
            'rent_cycle' => $agreement->rent_cycle->value,
            'commission_type' => $agreement->commission_type->value,
            'commission_rate_bps' => $agreement->commission_rate_bps,
            'commission_fixed_amount' => (string) $agreement->commission_fixed_amount,
            'status' => $agreement->status->value,
        ];
    }
}
