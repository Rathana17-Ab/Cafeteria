<?php

namespace App\Policies\Concerns;

use App\Models\Counter;
use App\Models\User;

trait ChecksCounterPurchasingAccess
{
    protected function canManageCounterPurchasing(User $user, Counter $counter): bool
    {
        if ($user->isCounterAdmin($counter)) {
            return true;
        }

        $vendor = $counter->vendor;

        return $counter->isVendorOperated()
            && $vendor !== null
            && $user->isVendorManager($vendor)
            && $user->hasCounterAccess($counter);
    }
}
