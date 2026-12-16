<?php

namespace App\Models;

use App\Concerns\FormatsMoney;
use App\Enums\CounterOwnershipType;
use App\Enums\PurchaseOrderStatus;
use DomainException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    use FormatsMoney;

    protected $fillable = [
        'po_number',
        'ownership_type',
        'vendor_id',
        'counter_id',
        'supplier_id',
        'purchase_request_id',
        'status',
        'expected_delivery_date',
        'dispatched_at',
        'delivery_reference',
        'subtotal_amount',
        'tax_amount',
        'total_amount',
        'notes',
        'created_by',
        'approved_by',
        'issued_at',
        'received_at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'ownership_type' => CounterOwnershipType::class,
        'status' => PurchaseOrderStatus::class,
        'expected_delivery_date' => 'date',
        'dispatched_at' => 'datetime',
        'subtotal_amount' => 'integer',
        'tax_amount' => 'integer',
        'total_amount' => 'integer',
        'issued_at' => 'datetime',
        'received_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $order): void {
            $order->status ??= PurchaseOrderStatus::Draft;
        });

        static::saving(function (self $order): void {
            $counter = $order->relationLoaded('counter')
                ? $order->counter
                : Counter::find($order->counter_id);
            $supplier = $order->relationLoaded('supplier')
                ? $order->supplier
                : Supplier::find($order->supplier_id);

            if ($counter !== null) {
                $order->ownership_type = $counter->ownership_type ?? CounterOwnershipType::UniversityOwned;
                $order->vendor_id = $counter->isVendorOperated() ? $counter->vendor_id : null;

                if ($supplier !== null && ! $supplier->matchesCounterOwnership($counter)) {
                    throw new DomainException('Supplier ownership does not match the purchase order counter.');
                }
            }

            if ($order->purchase_request_id !== null) {
                $pr = $order->relationLoaded('purchaseRequest')
                    ? $order->purchaseRequest
                    : PurchaseRequest::find($order->purchase_request_id);
                if ($pr !== null && $pr->counter_id !== $order->counter_id) {
                    throw new DomainException('Linked purchase request belongs to a different counter.');
                }
            }

            if ($order->subtotal_amount < 0 || $order->tax_amount < 0 || $order->total_amount < 0) {
                throw new DomainException('Purchase order totals cannot be negative.');
            }
        });
    }

    /** @return Attribute<string, string> */
    protected function formattedTotal(): Attribute
    {
        return $this->money('total_amount');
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

    /** @return BelongsTo<PurchaseRequest, $this> */
    public function purchaseRequest(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** @return HasMany<PurchaseOrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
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
}
