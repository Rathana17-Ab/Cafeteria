<?php

namespace App\Models;

use App\Enums\CounterOwnershipType;
use App\Enums\SupplierStatus;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Supplier extends Model
{
    protected $fillable = [
        'supplier_code',
        'ownership_type',
        'vendor_id',
        'name',
        'contact_name',
        'email',
        'phone',
        'address',
        'tax_id',
        'payment_terms_days',
        'status',
        'notes',
        'created_by',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'ownership_type' => CounterOwnershipType::class,
        'status' => SupplierStatus::class,
        'payment_terms_days' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $supplier): void {
            $supplier->ownership_type ??= CounterOwnershipType::UniversityOwned;
            $supplier->status ??= SupplierStatus::Active;
            $supplier->payment_terms_days ??= 30;
        });

        static::saving(function (self $supplier): void {
            $ownership = $supplier->ownership_type ?? CounterOwnershipType::UniversityOwned;
            $supplier->ownership_type = $ownership;

            if ($ownership === CounterOwnershipType::UniversityOwned) {
                $supplier->vendor_id = null;
            } elseif ($supplier->vendor_id === null) {
                throw new DomainException('A vendor-operated supplier must belong to a vendor.');
            }

            $supplier->supplier_code = Str::upper(trim((string) $supplier->supplier_code));
            if ($supplier->supplier_code === '') {
                throw new DomainException('Supplier code is required.');
            }

            if ($supplier->payment_terms_days < 0) {
                throw new DomainException('Supplier payment terms days cannot be negative.');
            }
        });
    }

    public function isUniversityOwned(): bool
    {
        return $this->ownership_type === CounterOwnershipType::UniversityOwned;
    }

    public function isVendorOwned(): bool
    {
        return $this->ownership_type === CounterOwnershipType::VendorOperated;
    }

    public function isActive(): bool
    {
        return $this->status === SupplierStatus::Active;
    }

    public function matchesCounterOwnership(Counter $counter): bool
    {
        $counterOwnership = $counter->ownership_type ?? CounterOwnershipType::UniversityOwned;
        if ($this->ownership_type !== $counterOwnership) {
            return false;
        }

        return $counterOwnership === CounterOwnershipType::UniversityOwned
            ? $this->vendor_id === null && $counter->vendor_id === null
            : $this->vendor_id !== null && $this->vendor_id === $counter->vendor_id;
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForOwner(Builder $query, CounterOwnershipType $ownership, ?int $vendorId = null): Builder
    {
        return $query
            ->where('ownership_type', $ownership->value)
            ->when(
                $ownership === CounterOwnershipType::VendorOperated && $vendorId !== null,
                fn (Builder $q) => $q->where('vendor_id', $vendorId),
                fn (Builder $q) => $q->whereNull('vendor_id'),
            );
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', SupplierStatus::Active->value);
    }

    /** @return BelongsTo<Vendor, $this> */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<PurchaseRequest, $this> */
    public function purchaseRequests(): HasMany
    {
        return $this->hasMany(PurchaseRequest::class);
    }

    /** @return HasMany<PurchaseOrder, $this> */
    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    /** @return HasMany<GoodsReceipt, $this> */
    public function goodsReceipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class);
    }

    /** @return HasMany<SupplierInvoice, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(SupplierInvoice::class);
    }

    /** @return HasMany<SupplierPayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }
}
