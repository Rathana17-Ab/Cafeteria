<?php

namespace App\Policies;

use App\Enums\AgreementStatus;
use App\Models\BusinessAgreement;
use App\Models\User;

class BusinessAgreementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessAdminConsole();
    }

    public function view(User $user, BusinessAgreement $agreement): bool
    {
        if ($user->canAccessAdminConsole()) {
            return true;
        }

        $vendor = $agreement->vendor;

        return $vendor !== null && $user->isVendorOwner($vendor);
    }

    public function create(User $user): bool
    {
        return $user->canAccessAdminConsole();
    }

    public function update(User $user, BusinessAgreement $agreement): bool
    {
        return $agreement->status === AgreementStatus::Draft
            && $user->canAccessAdminConsole();
    }

    public function submit(User $user, BusinessAgreement $agreement): bool
    {
        return $agreement->status === AgreementStatus::Draft
            && $user->canAccessAdminConsole();
    }

    public function approve(User $user, BusinessAgreement $agreement): bool
    {
        return in_array($agreement->status, [AgreementStatus::Draft, AgreementStatus::PendingApproval], true)
            && $user->isSuperAdmin();
    }

    public function terminate(User $user, BusinessAgreement $agreement): bool
    {
        return ! in_array($agreement->status, [AgreementStatus::Terminated, AgreementStatus::Expired], true)
            && $user->isSuperAdmin();
    }
}
