<?php

namespace App\Policies;

use App\Models\Counter;
use App\Models\GoodsReceipt;
use App\Models\User;

class GoodsReceiptPolicy
{
    public function viewAny(User $user, Counter $counter): bool
    {
        return $user->hasCounterAccess($counter);
    }

    public function view(User $user, GoodsReceipt $goodsReceipt): bool
    {
        $counter = $goodsReceipt->counter;

        return $counter !== null && $user->hasCounterAccess($counter);
    }

    public function create(User $user, Counter $counter): bool
    {
        return $user->hasCounterAccess($counter);
    }
}
