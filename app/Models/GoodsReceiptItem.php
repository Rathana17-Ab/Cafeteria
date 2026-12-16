<?php

namespace App\Models;

use App\Concerns\FormatsMoney;
use DomainException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class GoodsReceiptItem extends Model
{
    use FormatsMoney;

    protected $fillable = [
        'goods_receipt_id',
        'purchase_order_item_id',
        'ingredient_id',
        'quantity_received',
        'quantity_rejected',
        'unit_cost',
        'line_total',
        'notes',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'quantity_received' => 'decimal:3',
        'quantity_rejected' => 'decimal:3',
        'unit_cost' => 'integer',
        'line_total' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $line): void {
            if ((float) $line->quantity_received <= 0 && (float) $line->quantity_rejected <= 0) {
                throw new DomainException('Goods receipt line must record a positive received or rejected quantity.');
            }

            if ((float) $line->quantity_received < 0 || (float) $line->quantity_rejected < 0) {
                throw new DomainException('Received and rejected quantities cannot be negative.');
            }

            if ($line->unit_cost < 0) {
                throw new DomainException('Goods receipt unit cost cannot be negative.');
            }

            $receipt = $line->relationLoaded('goodsReceipt')
                ? $line->goodsReceipt
                : GoodsReceipt::with('counter')->find($line->goods_receipt_id);
            $poItem = $line->relationLoaded('purchaseOrderItem')
                ? $line->purchaseOrderItem
                : PurchaseOrderItem::find($line->purchase_order_item_id);

            if ($receipt !== null && $poItem !== null) {
                if ($poItem->purchase_order_id !== $receipt->purchase_order_id) {
                    throw new DomainException('Receipt line PO item does not belong to the parent purchase order.');
                }

                if ($poItem->ingredient_id !== $line->ingredient_id) {
                    throw new DomainException('Receipt line ingredient does not match the PO line ingredient.');
                }
            }

            $line->line_total = (int) round((float) $line->quantity_received * $line->unit_cost);
        });

        static::updating(function (): void {
            throw new LogicException('Goods receipt line items are immutable once recorded.');
        });

        static::deleting(function (): void {
            throw new LogicException('Goods receipt line items cannot be deleted.');
        });
    }

    /** @return Attribute<string, string> */
    protected function formattedLineTotal(): Attribute
    {
        return $this->money('line_total');
    }

    /** @return BelongsTo<GoodsReceipt, $this> */
    public function goodsReceipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class);
    }

    /** @return BelongsTo<PurchaseOrderItem, $this> */
    public function purchaseOrderItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderItem::class);
    }

    /** @return BelongsTo<Ingredient, $this> */
    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }
}
