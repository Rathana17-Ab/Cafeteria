<?php

namespace App\Models;

use App\Enums\AgreementStatus;
use App\Enums\VendorStatus;
use App\Enums\VendorUserRole;
use Database\Factories\VendorFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Vendor extends Model
{
    /** @use HasFactory<VendorFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'legal_name',
        'registration_no',
        'contact_name',
        'contact_email',
        'contact_phone',
        'address',
        'bank_name',
        'bank_account_name',
        'bank_account_number',
        'status',
        'notes',
        'created_by',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'status' => VendorStatus::class,
    ];

    protected static function booted(): void
    {
        static::creating(function (self $vendor): void {
            if (blank($vendor->slug)) {
                $vendor->slug = self::generateUniqueSlug($vendor->name);
            }
            $vendor->status ??= VendorStatus::Active;
        });
    }

    public static function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'vendor';
        $slug = $base;
        $suffix = 2;

        while (self::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    public function isActive(): bool
    {
        return $this->status === VendorStatus::Active;
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', VendorStatus::Active->value);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<Counter, $this> */
    public function counters(): HasMany
    {
        return $this->hasMany(Counter::class);
    }

    /** @return HasMany<BusinessAgreement, $this> */
    public function agreements(): HasMany
    {
        return $this->hasMany(BusinessAgreement::class);
    }

    /** @return HasMany<BusinessAgreement, $this> */
    public function activeAgreements(): HasMany
    {
        return $this->hasMany(BusinessAgreement::class)
            ->where('status', AgreementStatus::Active->value);
    }

    /** @return BelongsToMany<User, $this, VendorUser> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'vendor_users')
            ->using(VendorUser::class)
            ->withPivot(['role', 'is_active', 'assigned_by'])
            ->withTimestamps();
    }

    /** @return BelongsToMany<User, $this, VendorUser> */
    public function owners(): BelongsToMany
    {
        return $this->users()
            ->wherePivot('role', VendorUserRole::Owner->value)
            ->wherePivot('is_active', true);
    }

    /** @return BelongsToMany<User, $this, VendorUser> */
    public function managers(): BelongsToMany
    {
        return $this->users()
            ->wherePivot('role', VendorUserRole::Manager->value)
            ->wherePivot('is_active', true);
    }

    /** @return BelongsToMany<User, $this, VendorUser> */
    public function staff(): BelongsToMany
    {
        return $this->users()
            ->wherePivot('role', VendorUserRole::Staff->value)
            ->wherePivot('is_active', true);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return HasMany<Ingredient, $this> */
    public function ingredients(): HasMany
    {
        return $this->hasMany(Ingredient::class);
    }

    /** @return HasMany<InventoryItem, $this> */
    public function inventoryItems(): HasMany
    {
        return $this->hasMany(InventoryItem::class);
    }

    /** @return HasMany<Supplier, $this> */
    public function suppliers(): HasMany
    {
        return $this->hasMany(Supplier::class);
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

    /** @return HasMany<ExpenseCategory, $this> */
    public function expenseCategories(): HasMany
    {
        return $this->hasMany(ExpenseCategory::class);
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
}
