<?php

namespace App\Models;

use App\Concerns\FormatsMoney;
use App\Enums\CounterOwnershipType;
use App\Enums\SupplierPaymentMethod;
use DomainException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class SupplierPayment extends Model
{
    use FormatsMoney;

    protected $fillable = [
        'payment_code',
        'ownership_type',
        'vendor_id',
        'supplier_id',
        'supplier_invoice_id',
        'counter_id',
        'amount',
        'payment_method',
        'reference_no',
        'paid_at',
        'notes',
        'recorded_by',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'ownership_type' => CounterOwnershipType::class,
        'payment_method' => SupplierPaymentMethod::class,
        'amount' => 'integer',
        'paid_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $payment): void {
            if ($payment->amount <= 0) {
                throw new DomainException('Supplier payment amount must be greater than zero.');
            }

            $payment->paid_at ??= now();
            $payment->payment_method ??= SupplierPaymentMethod::BankTransfer;

            $invoice = $payment->relationLoaded('invoice')
                ? $payment->invoice
                : SupplierInvoice::find($payment->supplier_invoice_id);

            if ($invoice !== null) {
                $payment->supplier_id = $invoice->supplier_id;
                $payment->counter_id = $invoice->counter_id;
                $payment->ownership_type = $invoice->ownership_type ?? CounterOwnershipType::UniversityOwned;
                $payment->vendor_id = $invoice->vendor_id;
            }
        });

        static::updating(function (): void {
            throw new LogicException('Posted supplier payments are immutable financial records.');
        });

        static::deleting(function (): void {
            throw new LogicException('Posted supplier payments cannot be deleted.');
        });
    }

    /** @return Attribute<string, string> */
    protected function formattedAmount(): Attribute
    {
        return $this->money('amount');
    }

    /** @return BelongsTo<SupplierInvoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(SupplierInvoice::class, 'supplier_invoice_id');
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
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

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
