<?php

namespace App\Models;

use App\Concerns\FormatsMoney;
use DomainException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrderItem extends Model
{
    use FormatsMoney;

    protected $fillable = [
        'purchase_order_id',
        'ingredient_id',
        'quantity_ordered',
        'quantity_received',
        'unit_cost',
        'line_total',
        'notes',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'quantity_ordered' => 'decimal:3',
        'quantity_received' => 'decimal:3',
        'unit_cost' => 'integer',
        'line_total' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $line): void {
            if ((float) $line->quantity_ordered <= 0) {
                throw new DomainException('Ordered quantity must be greater than zero.');
            }

            if ((float) $line->quantity_received < 0) {
                throw new DomainException('Received quantity cannot be negative.');
            }

            if (round((float) $line->quantity_received - (float) $line->quantity_ordered, 3) > 0) {
                throw new DomainException('Received quantity cannot exceed ordered quantity.');
            }

            if ($line->unit_cost < 0) {
                throw new DomainException('Purchase order unit cost cannot be negative.');
            }

            $po = $line->relationLoaded('purchaseOrder')
                ? $line->purchaseOrder
                : PurchaseOrder::with('counter')->find($line->purchase_order_id);
            $ingredient = $line->relationLoaded('ingredient')
                ? $line->ingredient
                : Ingredient::find($line->ingredient_id);

            if ($po?->counter !== null && $ingredient !== null && ! $ingredient->matchesCounterOwnership($po->counter)) {
                throw new DomainException('Purchase order ingredient must match the counter\'s owner.');
            }

            $line->line_total = (int) round((float) $line->quantity_ordered * $line->unit_cost);
        });
    }

    /** @return Attribute<string, string> */
    protected function formattedUnitCost(): Attribute
    {
        return $this->money('unit_cost');
    }

    /** @return Attribute<string, string> */
    protected function formattedLineTotal(): Attribute
    {
        return $this->money('line_total');
    }

    public function remainingQuantity(): float
    {
        return max(0.0, round((float) $this->quantity_ordered - (float) $this->quantity_received, 3));
    }

    /** @return BelongsTo<PurchaseOrder, $this> */
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    /** @return BelongsTo<Ingredient, $this> */
    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }

    /** @return HasMany<GoodsReceiptItem, $this> */
    public function receiptItems(): HasMany
    {
        return $this->hasMany(GoodsReceiptItem::class);
    }
}
