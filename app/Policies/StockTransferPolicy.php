<?php

namespace App\Policies;

use App\Enums\CounterOwnershipType;
use App\Models\Counter;
use App\Models\StockTransfer;
use App\Models\User;

class StockTransferPolicy
{
    public function viewAny(User $user, Counter $counter): bool
    {
        return $user->hasCounterAccess($counter);
    }

    public function view(User $user, StockTransfer $transfer): bool
    {
        $fromCounter = $transfer->fromCounter;
        $toCounter = $transfer->toCounter;

        return ($fromCounter !== null && $user->hasCounterAccess($fromCounter))
            || ($toCounter !== null && $user->hasCounterAccess($toCounter));
    }

    public function create(User $user, Counter $fromCounter, ?Counter $toCounter = null): bool
    {
        if ($toCounter !== null && ! $this->sharesOwnership($fromCounter, $toCounter)) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($toCounter !== null && ! $user->hasCounterAccess($toCounter)) {
            return false;
        }

        if ($user->isCounterAdmin($fromCounter)) {
            return true;
        }

        $vendor = $fromCounter->vendor;

        return $fromCounter->isVendorOperated()
            && $vendor !== null
            && $user->isVendorManager($vendor)
            && $user->hasCounterAccess($fromCounter);
    }

    private function sharesOwnership(Counter $fromCounter, Counter $toCounter): bool
    {
        if ($fromCounter->id === $toCounter->id) {
            return false;
        }

        $fromOwnership = $fromCounter->ownership_type ?? CounterOwnershipType::UniversityOwned;
        $toOwnership = $toCounter->ownership_type ?? CounterOwnershipType::UniversityOwned;

        if ($fromOwnership !== $toOwnership) {
            return false;
        }

        if ($fromOwnership === CounterOwnershipType::UniversityOwned) {
            return $fromCounter->vendor_id === null && $toCounter->vendor_id === null;
        }

        return $fromCounter->vendor_id !== null && $fromCounter->vendor_id === $toCounter->vendor_id;
    }
}
