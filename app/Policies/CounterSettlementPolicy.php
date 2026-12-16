<?php

namespace App\Policies;

use App\Enums\SettlementStatus;
use App\Models\Counter;
use App\Models\CounterSettlement;
use App\Models\User;
use App\Models\Vendor;

class CounterSettlementPolicy
{
    public function viewAny(User $user, ?Vendor $vendor = null): bool
    {
        if ($user->canAccessAdminConsole()) {
            return true;
        }

        return $vendor !== null && $user->isVendorOwner($vendor);
    }

    public function view(User $user, CounterSettlement $settlement): bool
    {
        if ($user->canAccessAdminConsole()) {
            return true;
        }

        $vendor = $settlement->vendor;

        return $vendor !== null && $user->isVendorOwner($vendor);
    }

    public function generate(User $user, Counter $counter): bool
    {
        return $counter->isVendorOperated() && $user->canAccessAdminConsole();
    }

    public function finalize(User $user, CounterSettlement $settlement): bool
    {
        return $settlement->status === SettlementStatus::Draft
            && $user->canAccessAdminConsole();
    }

    public function void(User $user, CounterSettlement $settlement): bool
    {
        return $settlement->status !== SettlementStatus::Void
            && $settlement->amount_settled === 0
            && $user->canAccessAdminConsole();
    }

    public function recordPayment(User $user, CounterSettlement $settlement): bool
    {
        return in_array($settlement->status, [
            SettlementStatus::Finalized,
            SettlementStatus::PartiallySettled,
        ], true)
            && $settlement->remainingSettlementBalanceCents() > 0
            && $user->canAccessAdminConsole();
    }
}
