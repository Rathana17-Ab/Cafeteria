<?php

namespace App\Models;

use App\Concerns\FormatsMoney;
use DomainException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockCountItem extends Model
{
    use FormatsMoney;

    protected $fillable = [
        'stock_count_id',
        'inventory_item_id',
        'ingredient_id',
        'system_quantity',
        'counted_quantity',
        'variance_quantity',
        'unit_cost',
        'variance_cost',
        'notes',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'system_quantity' => 'decimal:3',
        'counted_quantity' => 'decimal:3',
        'variance_quantity' => 'decimal:3',
        'unit_cost' => 'decimal:2',
        'variance_cost' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $line): void {
            if ((float) $line->counted_quantity < 0) {
                throw new DomainException('Counted quantity cannot be negative.');
            }

            $variance = round((float) $line->counted_quantity - (float) $line->system_quantity, 3);
            $line->variance_quantity = number_format($variance, 3, '.', '');
            $line->variance_cost = number_format(round($variance * (float) $line->unit_cost), 2, '.', '');
        });
    }

    /** @return Attribute<string, string> */
    protected function formattedVarianceCost(): Attribute
    {
        return $this->money('variance_cost');
    }

    /** @return BelongsTo<StockCount, $this> */
    public function stockCount(): BelongsTo
    {
        return $this->belongsTo(StockCount::class);
    }

    /** @return BelongsTo<InventoryItem, $this> */
    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }

    /** @return BelongsTo<Ingredient, $this> */
    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }
}
