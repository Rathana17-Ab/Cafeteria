<?php

namespace App\Models;

use App\Concerns\FormatsMoney;
use App\Enums\CounterOwnershipType;
use App\Enums\SupplierInvoiceStatus;
use DomainException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupplierInvoice extends Model
{
    use FormatsMoney;

    protected $fillable = [
        'internal_code',
        'invoice_number',
        'ownership_type',
        'vendor_id',
        'counter_id',
        'supplier_id',
        'purchase_order_id',
        'goods_receipt_id',
        'status',
        'invoice_date',
        'due_date',
        'subtotal_amount',
        'tax_amount',
        'total_amount',
        'amount_paid',
        'notes',
        'recorded_by',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'ownership_type' => CounterOwnershipType::class,
        'status' => SupplierInvoiceStatus::class,
        'invoice_date' => 'date',
        'due_date' => 'date',
        'subtotal_amount' => 'integer',
        'tax_amount' => 'integer',
        'total_amount' => 'integer',
        'amount_paid' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $invoice): void {
            $invoice->status ??= SupplierInvoiceStatus::Pending;
        });

        static::saving(function (self $invoice): void {
            $counter = $invoice->relationLoaded('counter')
                ? $invoice->counter
                : Counter::find($invoice->counter_id);
            $supplier = $invoice->relationLoaded('supplier')
                ? $invoice->supplier
                : Supplier::find($invoice->supplier_id);

            if ($counter !== null) {
                $invoice->ownership_type = $counter->ownership_type ?? CounterOwnershipType::UniversityOwned;
                $invoice->vendor_id = $counter->isVendorOperated() ? $counter->vendor_id : null;

                if ($supplier !== null && ! $supplier->matchesCounterOwnership($counter)) {
                    throw new DomainException('Supplier ownership does not match the invoice counter.');
                }
            }

            if ($invoice->purchase_order_id !== null) {
                $po = $invoice->relationLoaded('purchaseOrder')
                    ? $invoice->purchaseOrder
                    : PurchaseOrder::find($invoice->purchase_order_id);
                if ($po !== null && ($po->counter_id !== $invoice->counter_id || $po->supplier_id !== $invoice->supplier_id)) {
                    throw new DomainException('Linked purchase order does not match this invoice\'s counter and supplier.');
                }
            }

            if ($invoice->goods_receipt_id !== null) {
                $grn = $invoice->relationLoaded('goodsReceipt')
                    ? $invoice->goodsReceipt
                    : GoodsReceipt::find($invoice->goods_receipt_id);
                if ($grn !== null && ($grn->counter_id !== $invoice->counter_id || $grn->supplier_id !== $invoice->supplier_id)) {
                    throw new DomainException('Linked goods receipt does not match this invoice\'s counter and supplier.');
                }
            }

            if ($invoice->subtotal_amount < 0 || $invoice->tax_amount < 0 || $invoice->total_amount < 0 || $invoice->amount_paid < 0) {
                throw new DomainException('Invoice amounts cannot be negative.');
            }

            if ($invoice->amount_paid > $invoice->total_amount) {
                throw new DomainException('Amount paid cannot exceed total invoice amount.');
            }
        });
    }

    /** @return Attribute<string, string> */
    protected function formattedTotal(): Attribute
    {
        return $this->money('total_amount');
    }

    /** @return Attribute<string, string> */
    protected function formattedPaid(): Attribute
    {
        return $this->money('amount_paid');
    }

    public function remainingBalanceCents(): int
    {
        return max(0, $this->total_amount - $this->amount_paid);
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

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return BelongsTo<PurchaseOrder, $this> */
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    /** @return BelongsTo<GoodsReceipt, $this> */
    public function goodsReceipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class);
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** @return HasMany<SupplierPayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }
}
