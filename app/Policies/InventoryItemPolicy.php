<?php

namespace App\Policies;

use App\Models\Counter;
use App\Models\InventoryItem;
use App\Models\User;

class InventoryItemPolicy
{
    public function viewAny(User $user, Counter $counter): bool
    {
        return $user->hasCounterAccess($counter);
    }

    public function view(User $user, InventoryItem $item): bool
    {
        $counter = $item->counter;

        return $counter !== null && $user->hasCounterAccess($counter);
    }

    public function receive(User $user, Counter $counter): bool
    {
        if ($counter->isUniversityOwned()) {
            return $user->hasCounterAccess($counter);
        }

        return $this->canManageCounterInventory($user, $counter);
    }

    public function adjust(User $user, Counter $counter): bool
    {
        return $this->canManageCounterInventory($user, $counter);
    }

    public function recordLoss(User $user, Counter $counter): bool
    {
        return $user->hasCounterAccess($counter);
    }

    public function manage(User $user, InventoryItem $item): bool
    {
        $counter = $item->counter;

        return $counter !== null && $this->canManageCounterInventory($user, $counter);
    }

    private function canManageCounterInventory(User $user, Counter $counter): bool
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
