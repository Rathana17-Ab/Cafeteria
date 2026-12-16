<?php

namespace App\Models;

use App\Concerns\FormatsMoney;
use App\Enums\CounterOwnershipType;
use DomainException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class GoodsReceipt extends Model
{
    use FormatsMoney;

    protected $fillable = [
        'receipt_code',
        'ownership_type',
        'vendor_id',
        'counter_id',
        'supplier_id',
        'purchase_order_id',
        'delivery_note_number',
        'received_by',
        'received_at',
        'total_received_value',
        'notes',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'ownership_type' => CounterOwnershipType::class,
        'received_at' => 'datetime',
        'total_received_value' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $receipt): void {
            $receipt->received_at ??= now();
        });

        static::saving(function (self $receipt): void {
            $po = $receipt->relationLoaded('purchaseOrder')
                ? $receipt->purchaseOrder
                : PurchaseOrder::with('counter')->find($receipt->purchase_order_id);

            if ($po !== null) {
                if ($receipt->counter_id !== $po->counter_id) {
                    throw new DomainException('Goods receipt counter must match the purchase order counter.');
                }

                if ($receipt->supplier_id !== $po->supplier_id) {
                    throw new DomainException('Goods receipt supplier must match the purchase order supplier.');
                }

                $receipt->ownership_type = $po->ownership_type ?? CounterOwnershipType::UniversityOwned;
                $receipt->vendor_id = $po->vendor_id;
            }

            if ($receipt->total_received_value < 0) {
                throw new DomainException('Total received value cannot be negative.');
            }
        });

        static::deleting(function (): void {
            throw new LogicException('Goods receipts are immutable stock records and cannot be deleted.');
        });
    }

    /** @return Attribute<string, string> */
    protected function formattedTotalValue(): Attribute
    {
        return $this->money('total_received_value');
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

    /** @return BelongsTo<User, $this> */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    /** @return HasMany<GoodsReceiptItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(GoodsReceiptItem::class);
    }

    /** @return HasMany<StockMovement, $this> */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /** @return HasMany<SupplierInvoice, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(SupplierInvoice::class);
    }
}
