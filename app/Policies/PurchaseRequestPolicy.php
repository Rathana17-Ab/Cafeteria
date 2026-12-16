<?php

namespace App\Policies;

use App\Enums\PurchaseRequestStatus;
use App\Models\Counter;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Policies\Concerns\ChecksCounterPurchasingAccess;

class PurchaseRequestPolicy
{
    use ChecksCounterPurchasingAccess;

    public function viewAny(User $user, Counter $counter): bool
    {
        return $user->hasCounterAccess($counter);
    }

    public function view(User $user, PurchaseRequest $purchaseRequest): bool
    {
        $counter = $purchaseRequest->counter;

        return $counter !== null && $user->hasCounterAccess($counter);
    }

    public function create(User $user, Counter $counter): bool
    {
        return $user->hasCounterAccess($counter);
    }

    public function submit(User $user, PurchaseRequest $purchaseRequest): bool
    {
        $counter = $purchaseRequest->counter;

        return $purchaseRequest->status === PurchaseRequestStatus::Draft
            && $counter !== null
            && $user->hasCounterAccess($counter);
    }

    public function approve(User $user, PurchaseRequest $purchaseRequest): bool
    {
        $counter = $purchaseRequest->counter;

        return $purchaseRequest->status === PurchaseRequestStatus::Submitted
            && $counter !== null
            && $this->canManageCounterPurchasing($user, $counter);
    }

    public function reject(User $user, PurchaseRequest $purchaseRequest): bool
    {
        return $this->approve($user, $purchaseRequest);
    }

    public function cancel(User $user, PurchaseRequest $purchaseRequest): bool
    {
        $counter = $purchaseRequest->counter;
        if ($counter === null) {
            return false;
        }

        if ($purchaseRequest->status === PurchaseRequestStatus::Approved) {
            return $this->canManageCounterPurchasing($user, $counter);
        }

        if (! in_array($purchaseRequest->status, [
            PurchaseRequestStatus::Draft,
            PurchaseRequestStatus::Submitted,
        ], true)) {
            return false;
        }

        return $this->canManageCounterPurchasing($user, $counter)
            || ($purchaseRequest->requested_by === $user->id && $user->hasCounterAccess($counter));
    }
}
