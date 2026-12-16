<?php

namespace App\Policies;

use App\Models\Counter;
use App\Models\FinancialTransaction;
use App\Models\User;
use App\Models\Vendor;

class FinancialTransactionPolicy
{
    public function viewAnyPlatform(User $user): bool
    {
        return $user->canAccessAdminConsole();
    }

    public function viewAnyVendor(User $user, Vendor $vendor): bool
    {
        return $user->canAccessAdminConsole() || $user->isVendorOwner($vendor);
    }

    public function viewAnyCounter(User $user, Counter $counter): bool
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

    public function view(User $user, FinancialTransaction $transaction): bool
    {
        $counter = $transaction->counter;
        if ($counter !== null) {
            return $this->viewAnyCounter($user, $counter);
        }

        $vendor = $transaction->vendor;
        if ($vendor !== null) {
            return $this->viewAnyVendor($user, $vendor);
        }

        return $user->canAccessAdminConsole();
    }
}
