<?php

namespace App\Policies;

use App\Models\Counter;
use App\Models\StockCount;
use App\Models\User;

class StockCountPolicy
{
    public function viewAny(User $user, Counter $counter): bool
    {
        return $user->hasCounterAccess($counter);
    }

    public function view(User $user, StockCount $stockCount): bool
    {
        $counter = $stockCount->counter;

        return $counter !== null && $user->hasCounterAccess($counter);
    }

    public function create(User $user, Counter $counter): bool
    {
        return $user->hasCounterAccess($counter);
    }

    public function recordCounts(User $user, StockCount $stockCount): bool
    {
        $counter = $stockCount->counter;

        return ! $stockCount->isApproved()
            && $counter !== null
            && $user->hasCounterAccess($counter);
    }

    public function approve(User $user, StockCount $stockCount): bool
    {
        $counter = $stockCount->counter;

        return ! $stockCount->isApproved()
            && $counter !== null
            && $user->isCounterAdmin($counter);
    }
}
