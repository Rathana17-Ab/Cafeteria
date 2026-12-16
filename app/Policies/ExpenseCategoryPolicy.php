<?php

namespace App\Policies;

use App\Enums\CounterOwnershipType;
use App\Models\ExpenseCategory;
use App\Models\User;
use App\Models\Vendor;

class ExpenseCategoryPolicy
{
    public function viewAny(User $user, ?CounterOwnershipType $ownership = null, ?Vendor $vendor = null): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($ownership === CounterOwnershipType::VendorOperated || $vendor !== null) {
            return $vendor !== null && $user->hasVendorAccess($vendor);
        }

        if ($user->activeVendors()->exists()) {
            return false;
        }

        return $user->isUniversityManager()
            || $user->counters()
                ->where('ownership_type', CounterOwnershipType::UniversityOwned->value)
                ->exists();
    }

    public function create(User $user, ?CounterOwnershipType $ownership = null, ?Vendor $vendor = null): bool
    {
        $resolvedOwnership = $ownership ?? ($vendor !== null
            ? CounterOwnershipType::VendorOperated
            : CounterOwnershipType::UniversityOwned);

        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($resolvedOwnership === CounterOwnershipType::VendorOperated) {
            if ($vendor === null) {
                return false;
            }

            return $user->isVendorOwner($vendor) || $user->isVendorManager($vendor);
        }

        if ($user->activeVendors()->exists()) {
            return false;
        }

        return $user->isUniversityManager();
    }

    public function update(User $user, ExpenseCategory $category): bool
    {
        return $this->create($user, $category->ownership_type, $category->vendor);
    }
}
