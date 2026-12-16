<?php

namespace App\Policies;

use App\Enums\PurchaseOrderStatus;
use App\Models\Counter;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Policies\Concerns\ChecksCounterPurchasingAccess;

class PurchaseOrderPolicy
{
    use ChecksCounterPurchasingAccess;

    public function viewAny(User $user, Counter $counter): bool
    {
        return $user->hasCounterAccess($counter);
    }

    public function view(User $user, PurchaseOrder $purchaseOrder): bool
    {
        $counter = $purchaseOrder->counter;

        return $counter !== null && $user->hasCounterAccess($counter);
    }

    public function create(User $user, Counter $counter): bool
    {
        return $this->canManageCounterPurchasing($user, $counter);
    }

    public function issue(User $user, PurchaseOrder $purchaseOrder): bool
    {
        $counter = $purchaseOrder->counter;

        return $purchaseOrder->status === PurchaseOrderStatus::Draft
            && $counter !== null
            && $this->canManageCounterPurchasing($user, $counter);
    }

    public function markInDelivery(User $user, PurchaseOrder $purchaseOrder): bool
    {
        $counter = $purchaseOrder->counter;

        return $purchaseOrder->status === PurchaseOrderStatus::Issued
            && $counter !== null
            && $user->hasCounterAccess($counter);
    }

    public function receiveGoods(User $user, PurchaseOrder $purchaseOrder): bool
    {
        $counter = $purchaseOrder->counter;

        return $purchaseOrder->status->canReceiveGoods()
            && $counter !== null
            && $user->hasCounterAccess($counter);
    }

    public function cancel(User $user, PurchaseOrder $purchaseOrder): bool
    {
        $counter = $purchaseOrder->counter;

        return in_array($purchaseOrder->status, [
            PurchaseOrderStatus::Draft,
            PurchaseOrderStatus::Issued,
            PurchaseOrderStatus::InDelivery,
        ], true)
            && $counter !== null
            && $this->canManageCounterPurchasing($user, $counter);
    }
}
