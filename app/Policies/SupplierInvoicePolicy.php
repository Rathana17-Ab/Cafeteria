<?php

namespace App\Policies;

use App\Enums\SupplierInvoiceStatus;
use App\Models\Counter;
use App\Models\SupplierInvoice;
use App\Models\User;
use App\Policies\Concerns\ChecksCounterPurchasingAccess;

class SupplierInvoicePolicy
{
    use ChecksCounterPurchasingAccess;

    public function viewAny(User $user, Counter $counter): bool
    {
        return $user->hasCounterAccess($counter);
    }

    public function view(User $user, SupplierInvoice $supplierInvoice): bool
    {
        $counter = $supplierInvoice->counter;

        return $counter !== null && $user->hasCounterAccess($counter);
    }

    public function create(User $user, Counter $counter): bool
    {
        return $this->canManageCounterPurchasing($user, $counter);
    }

    public function recordPayment(User $user, SupplierInvoice $supplierInvoice): bool
    {
        $counter = $supplierInvoice->counter;

        return ! in_array($supplierInvoice->status, [
            SupplierInvoiceStatus::Void,
            SupplierInvoiceStatus::Paid,
        ], true)
            && $counter !== null
            && $this->canManageCounterPurchasing($user, $counter);
    }
}
