<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vendor;

class VendorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessAdminConsole();
    }

    public function view(User $user, Vendor $vendor): bool
    {
        return $user->canAccessAdminConsole() || $user->hasVendorAccess($vendor);
    }

    public function create(User $user): bool
    {
        return $user->canAccessAdminConsole();
    }

    public function update(User $user, Vendor $vendor): bool
    {
        return $user->canAccessAdminConsole();
    }

    public function manageUsers(User $user, Vendor $vendor): bool
    {
        return $user->canAccessAdminConsole() || $user->isVendorOwner($vendor);
    }

    public function viewFinancials(User $user, Vendor $vendor): bool
    {
        return $user->canAccessAdminConsole() || $user->isVendorOwner($vendor);
    }
}
