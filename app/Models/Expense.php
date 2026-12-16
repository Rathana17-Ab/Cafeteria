<?php

namespace App\Models;

use App\Concerns\FormatsMoney;
use App\Enums\CounterOwnershipType;
use App\Enums\ExpenseAllocationMethod;
use App\Enums\ExpenseStatus;
use DomainException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Expense extends Model
{
    use FormatsMoney;

    protected $fillable = [
        'expense_code',
        'ownership_type',
        'vendor_id',
        'counter_id',
        'expense_category_id',
        'supplier_id',
        'parent_expense_id',
        'allocation_method',
        'title',
        'amount',
        'incurred_on',
        'payment_method',
        'reference_no',
        'status',
        'notes',
        'recorded_by',
        'approved_by',
        'approved_at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'ownership_type' => CounterOwnershipType::class,
        'allocation_method' => ExpenseAllocationMethod::class,
        'status' => ExpenseStatus::class,
        'amount' => 'integer',
        'incurred_on' => 'immutable_date',
        'approved_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $expense): void {
            $expense->ownership_type ??= CounterOwnershipType::UniversityOwned;
            $expense->allocation_method ??= ExpenseAllocationMethod::Direct;
            $expense->status ??= ExpenseStatus::Recorded;
        });

        static::saving(function (self $expense): void {
            if ($expense->amount <= 0) {
                throw new DomainException('Expense amount must be greater than zero.');
            }

            if ($expense->counter_id !== null) {
                $counter = $expense->relationLoaded('counter')
                    ? $expense->counter
                    : Counter::find($expense->counter_id);

                if ($counter !== null) {
                    $expense->ownership_type = $counter->ownership_type ?? CounterOwnershipType::UniversityOwned;
                    $expense->vendor_id = $counter->isVendorOperated() ? $counter->vendor_id : null;
                }
            }

            $ownership = $expense->ownership_type ?? CounterOwnershipType::UniversityOwned;
            if ($ownership === CounterOwnershipType::UniversityOwned) {
                $expense->vendor_id = null;
            } elseif ($expense->vendor_id === null) {
                throw new DomainException('A vendor expense must belong to a vendor.');
            }

            $category = $expense->relationLoaded('category')
                ? $expense->category
                : ExpenseCategory::find($expense->expense_category_id);

            if ($category !== null && ! $category->matchesOwner($ownership, $expense->vendor_id)) {
                throw new DomainException('Expense category ownership does not match the expense owner.');
            }

            if ($expense->supplier_id !== null) {
                $supplier = $expense->relationLoaded('supplier')
                    ? $expense->supplier
                    : Supplier::find($expense->supplier_id);
                if ($supplier !== null
                    && ($supplier->ownership_type !== $ownership || $supplier->vendor_id !== $expense->vendor_id)) {
                    throw new DomainException('Supplier ownership does not match the expense owner.');
                }
            }

            if ($expense->parent_expense_id !== null) {
                $parent = $expense->relationLoaded('parentExpense')
                    ? $expense->parentExpense
                    : self::find($expense->parent_expense_id);
                if ($parent !== null
                    && ($parent->ownership_type !== $ownership || $parent->vendor_id !== $expense->vendor_id)) {
                    throw new DomainException('Allocated expense owner must match its parent expense.');
                }
            }
        });
    }

    /** @return Attribute<string, string> */
    protected function formattedAmount(): Attribute
    {
        return $this->money('amount');
    }

    public function isUniversityOwned(): bool
    {
        return ($this->ownership_type ?? CounterOwnershipType::UniversityOwned) === CounterOwnershipType::UniversityOwned;
    }

    public function isVendorOwned(): bool
    {
        return $this->ownership_type === CounterOwnershipType::VendorOperated;
    }

    /** @return BelongsTo<Counter, $this> */
    public function counter(): BelongsTo
    {
        return $this->belongsTo(Counter::class);
    }

    /** @return BelongsTo<Vendor, $this> */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /** @return BelongsTo<ExpenseCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return BelongsTo<self, $this> */
    public function parentExpense(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_expense_id');
    }

    /** @return HasMany<self, $this> */
    public function allocations(): HasMany
    {
        return $this->hasMany(self::class, 'parent_expense_id');
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** @return HasMany<FinancialTransaction, $this> */
    public function financialTransactions(): HasMany
    {
        return $this->hasMany(FinancialTransaction::class);
    }
}
