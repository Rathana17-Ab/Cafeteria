<?php

namespace App\Policies;

use App\Enums\CounterOwnershipType;
use App\Enums\ExpenseStatus;
use App\Models\Counter;
use App\Models\Expense;
use App\Models\User;
use App\Models\Vendor;
use App\Policies\Concerns\ChecksCounterPurchasingAccess;

class ExpensePolicy
{
    use ChecksCounterPurchasingAccess;

    public function viewAny(User $user, Counter $counter): bool
    {
        return $this->canManageCounterPurchasing($user, $counter);
    }

    public function view(User $user, Expense $expense): bool
    {
        $counter = $expense->counter;
        if ($counter !== null) {
            return $this->canManageCounterPurchasing($user, $counter);
        }

        if ($expense->isVendorOwned()) {
            $vendor = $expense->vendor;

            return $vendor !== null && ($user->isSuperAdmin() || $user->isVendorOwner($vendor) || $user->isVendorManager($vendor));
        }

        return $user->canAccessAdminConsole();
    }

    public function create(User $user, Counter $counter): bool
    {
        return $this->canManageCounterPurchasing($user, $counter);
    }

    public function createAllocated(User $user, ?CounterOwnershipType $ownership = null, ?Vendor $vendor = null): bool
    {
        $resolvedOwnership = $ownership ?? ($vendor !== null
            ? CounterOwnershipType::VendorOperated
            : CounterOwnershipType::UniversityOwned);

        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($resolvedOwnership === CounterOwnershipType::VendorOperated) {
            return $vendor !== null && ($user->isVendorOwner($vendor) || $user->isVendorManager($vendor));
        }

        if ($user->activeVendors()->exists()) {
            return false;
        }

        return $user->isUniversityManager();
    }

    public function approve(User $user, Expense $expense): bool
    {
        if ($expense->status !== ExpenseStatus::Recorded) {
            return false;
        }

        return $this->canModifyRecordedExpense($user, $expense);
    }

    public function void(User $user, Expense $expense): bool
    {
        if ($expense->status === ExpenseStatus::Void) {
            return false;
        }

        return $this->canModifyRecordedExpense($user, $expense);
    }

    private function canModifyRecordedExpense(User $user, Expense $expense): bool
    {
        $counter = $expense->counter;
        if ($counter !== null) {
            return $user->isCounterAdmin($counter);
        }

        if ($expense->isVendorOwned()) {
            $vendor = $expense->vendor;

            return $vendor !== null && ($user->isSuperAdmin() || $user->isVendorOwner($vendor));
        }

        return $user->canAccessAdminConsole();
    }
}
