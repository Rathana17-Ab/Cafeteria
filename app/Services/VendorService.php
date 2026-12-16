<?php

namespace App\Services;

use App\Enums\AgreementStatus;
use App\Enums\CounterOwnershipType;
use App\Enums\CounterRole;
use App\Enums\VendorStatus;
use App\Enums\VendorUserRole;
use App\Models\BusinessAgreement;
use App\Models\Counter;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorUser;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Manages vendor profiles, vendor team memberships, and counter-ownership
 * transitions while preserving strict tenant boundaries between vendors.
 */
class VendorService
{
    /**
     * Create a new vendor profile and optionally assign an initial Vendor Owner.
     *
     * @param  array<string, mixed>  $data
     */
    public function createVendor(array $data, ?User $actor = null, ?User $initialOwner = null): Vendor
    {
        return DB::transaction(function () use ($data, $actor, $initialOwner): Vendor {
            $payload = [
                'name' => trim((string) ($data['name'] ?? '')),
                'slug' => isset($data['slug']) && trim((string) $data['slug']) !== ''
                    ? trim((string) $data['slug'])
                    : null,
                'legal_name' => $data['legal_name'] ?? null,
                'registration_no' => $data['registration_no'] ?? null,
                'contact_name' => trim((string) ($data['contact_name'] ?? '')),
                'contact_email' => $data['contact_email'] ?? null,
                'contact_phone' => $data['contact_phone'] ?? null,
                'address' => $data['address'] ?? null,
                'bank_name' => $data['bank_name'] ?? null,
                'bank_account_name' => $data['bank_account_name'] ?? null,
                'bank_account_number' => $data['bank_account_number'] ?? null,
                'status' => $data['status'] ?? VendorStatus::Active,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor?->id,
            ];

            $vendor = Vendor::create($payload);

            if ($initialOwner !== null) {
                $this->assignUser($vendor, $initialOwner, VendorUserRole::Owner, $actor, true);
            }

            return $vendor->fresh() ?? $vendor;
        });
    }

    /**
     * Update vendor profile attributes.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateVendor(Vendor $vendor, array $data): Vendor
    {
        return DB::transaction(function () use ($vendor, $data): Vendor {
            $allowed = [
                'name',
                'legal_name',
                'registration_no',
                'contact_name',
                'contact_email',
                'contact_phone',
                'address',
                'bank_name',
                'bank_account_name',
                'bank_account_number',
                'status',
                'notes',
            ];

            $updates = array_intersect_key($data, array_flip($allowed));

            if (array_key_exists('name', $updates)) {
                $updates['name'] = trim((string) $updates['name']);
            }
            if (array_key_exists('contact_name', $updates)) {
                $updates['contact_name'] = trim((string) $updates['contact_name']);
            }

            $vendor->update($updates);

            return $vendor->fresh() ?? $vendor;
        });
    }

    /**
     * Attach a user to a vendor or update their role/active state.
     * Enforces single-vendor exclusivity for active accounts and protects the last active owner.
     */
    public function assignUser(
        Vendor $vendor,
        User $user,
        VendorUserRole $role,
        ?User $actor = null,
        bool $isActive = true,
    ): VendorUser {
        return DB::transaction(function () use ($vendor, $user, $role, $actor, $isActive): VendorUser {
            if ($isActive && $user->activeVendors()->where('vendors.id', '!=', $vendor->id)->exists()) {
                throw new DomainException('This user already belongs to another active vendor.');
            }

            if (! $isActive || $role !== VendorUserRole::Owner) {
                $this->guardLastActiveOwner($vendor, $user);
            }

            $pivot = VendorUser::updateOrCreate(
                [
                    'vendor_id' => $vendor->id,
                    'user_id' => $user->id,
                ],
                [
                    'role' => $role,
                    'is_active' => $isActive,
                    'assigned_by' => $actor?->id,
                ],
            );

            if (! $isActive) {
                $this->detachUserFromVendorCounters($vendor, $user);
            }

            return $pivot;
        });
    }

    /**
     * Remove a user from a vendor and atomically strip any stale counter access on that vendor's counters.
     */
    public function removeUser(Vendor $vendor, User $user): void
    {
        DB::transaction(function () use ($vendor, $user): void {
            $this->guardLastActiveOwner($vendor, $user);

            $vendor->users()->detach($user->id);
            $this->detachUserFromVendorCounters($vendor, $user);
        });
    }

    /**
     * Assign a counter to be operated by an independent vendor.
     */
    public function assignCounterToVendor(Counter $counter, Vendor $vendor): Counter
    {
        return DB::transaction(function () use ($counter, $vendor): Counter {
            $lockedCounter = Counter::query()->whereKey($counter->id)->lockForUpdate()->firstOrFail();
            $lockedVendor = Vendor::query()->whereKey($vendor->id)->lockForUpdate()->firstOrFail();

            if (! $lockedVendor->isActive()) {
                throw new DomainException('Only active vendors can be assigned to operate a counter.');
            }

            $conflictingAgreements = BusinessAgreement::query()
                ->where('counter_id', $lockedCounter->id)
                ->whereIn('status', [
                    AgreementStatus::Active->value,
                    AgreementStatus::PendingApproval->value,
                ])
                ->where('vendor_id', '!=', $lockedVendor->id)
                ->exists();

            if ($conflictingAgreements) {
                throw new DomainException('Terminate active or pending agreements for the current vendor before reassigning this counter.');
            }

            if ($lockedCounter->vendor_id !== $lockedVendor->id) {
                $activeVendorUserIds = $lockedVendor->users()
                    ->wherePivot('is_active', true)
                    ->pluck('users.id')
                    ->all();

                if ($activeVendorUserIds === []) {
                    $lockedCounter->users()->detach();
                } else {
                    $staleIds = $lockedCounter->users()
                        ->whereNotIn('users.id', $activeVendorUserIds)
                        ->pluck('users.id')
                        ->all();

                    if ($staleIds !== []) {
                        $lockedCounter->users()->detach($staleIds);
                    }
                }
            }

            $lockedCounter->update([
                'ownership_type' => CounterOwnershipType::VendorOperated,
                'vendor_id' => $lockedVendor->id,
            ]);

            return $lockedCounter->fresh('vendor') ?? $lockedCounter;
        });
    }

    /**
     * Convert a counter back to university-operated ownership once no active/pending vendor contracts remain.
     */
    public function convertCounterToUniversityOwned(Counter $counter): Counter
    {
        return DB::transaction(function () use ($counter): Counter {
            $lockedCounter = Counter::query()->whereKey($counter->id)->lockForUpdate()->firstOrFail();

            $blockingAgreements = BusinessAgreement::query()
                ->where('counter_id', $lockedCounter->id)
                ->whereIn('status', [
                    AgreementStatus::Active->value,
                    AgreementStatus::PendingApproval->value,
                ])
                ->exists();

            if ($blockingAgreements) {
                throw new DomainException('Terminate active or pending business agreements before converting this counter to university-owned.');
            }

            if ($lockedCounter->vendor_id !== null) {
                $vendorUserIds = DB::table('vendor_users')
                    ->where('vendor_id', $lockedCounter->vendor_id)
                    ->pluck('user_id')
                    ->all();

                if ($vendorUserIds !== []) {
                    $lockedCounter->users()->detach($vendorUserIds);
                }
            }

            $lockedCounter->update([
                'ownership_type' => CounterOwnershipType::UniversityOwned,
                'vendor_id' => null,
            ]);

            return $lockedCounter->fresh() ?? $lockedCounter;
        });
    }

    /**
     * Assign or update a user's counter_users role while enforcing vendor tenant isolation.
     */
    public function assignUserToCounter(Counter $counter, User $user, CounterRole $role = CounterRole::Staff): void
    {
        DB::transaction(function () use ($counter, $user, $role): void {
            $lockedCounter = Counter::query()->whereKey($counter->id)->lockForUpdate()->firstOrFail();

            if ($lockedCounter->isVendorOperated()) {
                $belongsToVendor = $lockedCounter->vendor_id !== null
                    && $user->activeVendors()->where('vendors.id', $lockedCounter->vendor_id)->exists();

                if (! $belongsToVendor) {
                    throw new DomainException('Users assigned to a vendor-operated counter must belong to that vendor.');
                }
            }

            if ($lockedCounter->users()->where('users.id', $user->id)->exists()) {
                $lockedCounter->users()->updateExistingPivot($user->id, ['role' => $role->value]);
            } else {
                $lockedCounter->users()->attach($user->id, ['role' => $role->value]);
            }
        });
    }

    private function guardLastActiveOwner(Vendor $vendor, User $targetUser): void
    {
        $isTargetActiveOwner = $vendor->owners()
            ->where('users.id', $targetUser->id)
            ->exists();

        if (! $isTargetActiveOwner) {
            return;
        }

        $otherOwnersExist = $vendor->owners()
            ->where('users.id', '!=', $targetUser->id)
            ->exists();

        if (! $otherOwnersExist) {
            throw new DomainException('Cannot remove or demote the last active owner of this vendor.');
        }
    }

    private function detachUserFromVendorCounters(Vendor $vendor, User $user): void
    {
        $counterIds = $vendor->counters()->pluck('id')->all();

        if ($counterIds !== []) {
            DB::table('counter_users')
                ->where('user_id', $user->id)
                ->whereIn('counter_id', $counterIds)
                ->delete();
        }
    }
}
