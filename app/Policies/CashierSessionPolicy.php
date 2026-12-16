<?php

namespace App\Policies;

use App\Models\CashierSession;
use App\Models\Counter;
use App\Models\User;

class CashierSessionPolicy
{
    public function viewAny(User $user, Counter $counter): bool
    {
        return $user->hasCounterAccess($counter);
    }

    public function view(User $user, CashierSession $session): bool
    {
        return $user->hasCounterAccess($session->counter);
    }

    public function open(User $user, Counter $counter): bool
    {
        return $user->hasCounterAccess($counter);
    }

    public function recordMovement(User $user, CashierSession $session): bool
    {
        return $session->isOpen() && $user->hasCounterAccess($session->counter);
    }

    public function close(User $user, CashierSession $session): bool
    {
        return $session->isOpen() && $user->hasCounterAccess($session->counter);
    }

    public function approve(User $user, CashierSession $session): bool
    {
        return $session->isClosed() && $user->isCounterAdmin($session->counter);
    }
}
