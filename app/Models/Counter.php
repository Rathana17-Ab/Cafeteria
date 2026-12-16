<?php

namespace App\Models;

use App\Enums\AgreementStatus;
use App\Enums\CashierSessionStatus;
use App\Enums\CounterOwnershipType;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Counter extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'image_url',
        'status',
        'ownership_type',
        'vendor_id',
        'operating_hours',
        'location',
    ];

    protected $casts = [
        'operating_hours' => 'array',
        'status' => 'string',
        'ownership_type' => CounterOwnershipType::class,
    ];

    protected static function booted(): void
    {
        static::creating(function (self $counter): void {
            $counter->ownership_type ??= CounterOwnershipType::UniversityOwned;
        });

        static::saving(function (self $counter): void {
            $ownership = $counter->ownership_type ?? CounterOwnershipType::UniversityOwned;

            if ($ownership === CounterOwnershipType::UniversityOwned) {
                $counter->vendor_id = null;
            } elseif ($counter->vendor_id === null) {
                throw new DomainException('A vendor-operated counter must be assigned to a vendor.');
            }
        });
    }

    /** @return HasMany<MenuItem, $this> */
    public function menuItems(): HasMany
    {
        return $this->hasMany(MenuItem::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'counter_users')
            ->withPivot('role')
            ->withTimestamps();
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return HasMany<CashierSession, $this> */
    public function cashierSessions(): HasMany
    {
        return $this->hasMany(CashierSession::class);
    }

    /** @return HasOne<CashierSession, $this> */
    public function openCashierSession(): HasOne
    {
        return $this->hasOne(CashierSession::class)
            ->where('status', CashierSessionStatus::Open->value)
            ->latestOfMany('opened_at');
    }

    /** @return HasMany<CashMovement, $this> */
    public function cashMovements(): HasMany
    {
        return $this->hasMany(CashMovement::class);
    }

    /** @return HasMany<InventoryItem, $this> */
    public function inventoryItems(): HasMany
    {
        return $this->hasMany(InventoryItem::class);
    }

    /** @return HasMany<InventoryItem, $this> */
    public function lowStockItems(): HasMany
    {
        return $this->hasMany(InventoryItem::class)->where('is_low_stock', true);
    }

    /** @return HasMany<Recipe, $this> */
    public function recipes(): HasMany
    {
        return $this->hasMany(Recipe::class);
    }

    /** @return HasMany<StockCount, $this> */
    public function stockCounts(): HasMany
    {
        return $this->hasMany(StockCount::class);
    }

    /** @return HasMany<StockMovement, $this> */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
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
    public function supplierInvoices(): HasMany
    {
        return $this->hasMany(SupplierInvoice::class);
    }

    /** @return HasMany<SupplierPayment, $this> */
    public function supplierPayments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }

    /** @return HasMany<Expense, $this> */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /** @return HasMany<CounterSettlement, $this> */
    public function settlements(): HasMany
    {
        return $this->hasMany(CounterSettlement::class);
    }

    /** @return HasMany<SettlementPayment, $this> */
    public function settlementPayments(): HasMany
    {
        return $this->hasMany(SettlementPayment::class);
    }

    /** @return HasMany<FinancialTransaction, $this> */
    public function financialTransactions(): HasMany
    {
        return $this->hasMany(FinancialTransaction::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function admins(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'counter_users')
            ->wherePivot('role', 'admin')
            ->withTimestamps();
    }

    /** @return BelongsToMany<User, $this> */
    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'counter_users')
            ->wherePivot('role', 'staff')
            ->withTimestamps();
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isUniversityOwned(): bool
    {
        return ($this->ownership_type ?? CounterOwnershipType::UniversityOwned) === CounterOwnershipType::UniversityOwned;
    }

    public function isVendorOperated(): bool
    {
        return $this->ownership_type === CounterOwnershipType::VendorOperated;
    }

    /** @return BelongsTo<Vendor, $this> */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /** @return HasMany<BusinessAgreement, $this> */
    public function agreements(): HasMany
    {
        return $this->hasMany(BusinessAgreement::class);
    }

    /** @return HasOne<BusinessAgreement, $this> */
    public function activeAgreement(): HasOne
    {
        return $this->hasOne(BusinessAgreement::class)
            ->where('status', AgreementStatus::Active->value)
            ->latestOfMany('effective_from');
    }

    public function effectiveAgreementForDate(?CarbonInterface $date = null): ?BusinessAgreement
    {
        return $this->agreements()
            ->activeOn($date)
            ->latest('effective_from')
            ->first();
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeUniversityOwned(Builder $query): Builder
    {
        return $query->where('ownership_type', CounterOwnershipType::UniversityOwned->value);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVendorOperated(Builder $query): Builder
    {
        return $query->where('ownership_type', CounterOwnershipType::VendorOperated->value);
    }
}
