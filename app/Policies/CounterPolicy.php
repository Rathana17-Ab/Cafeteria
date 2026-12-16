<?php

namespace App\Policies;

use App\Models\Counter;
use App\Models\User;

class CounterPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessAdminConsole();
    }

    public function create(User $user): bool
    {
        return $user->canAccessAdminConsole();
    }

    public function view(User $user, Counter $counter): bool
    {
        return $user->hasCounterAccess($counter);
    }

    public function update(User $user, Counter $counter): bool
    {
        return $user->isCounterAdmin($counter);
    }

    public function delete(User $user, Counter $counter): bool
    {
        return $user->isSuperAdmin();
    }

    public function manageOwnership(User $user, Counter $counter): bool
    {
        return $user->isSuperAdmin();
    }

    public function manageUsers(User $user, Counter $counter): bool
    {
        return $user->isCounterAdmin($counter);
    }

    public function manageMenuItems(User $user, Counter $counter): bool
    {
        return $user->hasCounterAccess($counter);
    }

    public function manageOrders(User $user, Counter $counter): bool
    {
        return $user->hasCounterAccess($counter);
    }
}
