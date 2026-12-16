<?php

namespace App\Models;

use App\Concerns\FormatsMoney;
use App\Enums\CounterOwnershipType;
use App\Enums\FinancialDirection;
use App\Enums\FinancialTransactionCategory;
use DomainException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Append-only immutable financial ledger tracking real collections, sandbox simulations,
 * expenses, supplier payments, and vendor settlements separately by ownership.
 */
class FinancialTransaction extends Model
{
    use FormatsMoney;

    protected $fillable = [
        'transaction_code',
        'ownership_type',
        'vendor_id',
        'counter_id',
        'category',
        'direction',
        'amount',
        'payment_method',
        'is_sandbox',
        'reference_no',
        'description',
        'order_id',
        'payment_id',
        'expense_id',
        'supplier_payment_id',
        'counter_settlement_id',
        'settlement_payment_id',
        'recorded_by',
        'occurred_at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'ownership_type' => CounterOwnershipType::class,
        'category' => FinancialTransactionCategory::class,
        'direction' => FinancialDirection::class,
        'amount' => 'integer',
        'is_sandbox' => 'boolean',
        'occurred_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $transaction): void {
            if ($transaction->amount <= 0) {
                throw new DomainException('Financial transaction amount must be greater than zero.');
            }

            $transaction->occurred_at ??= now();
            $transaction->ownership_type ??= CounterOwnershipType::UniversityOwned;

            if ($transaction->ownership_type === CounterOwnershipType::UniversityOwned) {
                $transaction->vendor_id = null;
            } elseif ($transaction->vendor_id === null) {
                throw new DomainException('A vendor-scoped financial transaction must specify a vendor.');
            }
        });

        static::updating(function (): void {
            throw new LogicException('Financial transactions are immutable audit records.');
        });

        static::deleting(function (): void {
            throw new LogicException('Financial transactions cannot be deleted.');
        });
    }

    /** @return Attribute<string, string> */
    protected function formattedAmount(): Attribute
    {
        return $this->money('amount');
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

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /** @return BelongsTo<Expense, $this> */
    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }

    /** @return BelongsTo<SupplierPayment, $this> */
    public function supplierPayment(): BelongsTo
    {
        return $this->belongsTo(SupplierPayment::class);
    }

    /** @return BelongsTo<CounterSettlement, $this> */
    public function settlement(): BelongsTo
    {
        return $this->belongsTo(CounterSettlement::class, 'counter_settlement_id');
    }

    /** @return BelongsTo<SettlementPayment, $this> */
    public function settlementPayment(): BelongsTo
    {
        return $this->belongsTo(SettlementPayment::class);
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
