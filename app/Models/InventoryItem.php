<?php

namespace App\Models;

use App\Concerns\FormatsMoney;
use App\Enums\CounterOwnershipType;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    use FormatsMoney;

    protected $fillable = [
        'counter_id',
        'ingredient_id',
        'ownership_type',
        'vendor_id',
        'quantity_on_hand',
        'reorder_level',
        'average_unit_cost',
        'is_low_stock',
        'last_received_at',
        'last_counted_at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'ownership_type' => CounterOwnershipType::class,
        'quantity_on_hand' => 'decimal:3',
        'reorder_level' => 'decimal:3',
        'average_unit_cost' => 'decimal:2',
        'is_low_stock' => 'boolean',
        'last_received_at' => 'datetime',
        'last_counted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $item): void {
            $counter = $item->relationLoaded('counter')
                ? $item->counter
                : Counter::find($item->counter_id);
            $ingredient = $item->relationLoaded('ingredient')
                ? $item->ingredient
                : Ingredient::find($item->ingredient_id);

            if ($counter !== null && $ingredient !== null) {
                if (! $ingredient->matchesCounterOwnership($counter)) {
                    throw new DomainException('Inventory items cannot cross university and vendor ownership boundaries.');
                }

                $item->ownership_type = $counter->ownership_type ?? CounterOwnershipType::UniversityOwned;
                $item->vendor_id = $counter->isVendorOperated() ? $counter->vendor_id : null;
            }

            if ((float) $item->reorder_level < 0 || (float) $item->average_unit_cost < 0) {
                throw new DomainException('Reorder level and average cost cannot be negative.');
            }

            $item->is_low_stock = $item->shouldFlagLowStock();
        });
    }

    /** @return Attribute<string, string> */
    protected function formattedAverageCost(): Attribute
    {
        return $this->money('average_unit_cost');
    }

    public function shouldFlagLowStock(): bool
    {
        $reorder = (float) $this->reorder_level;
        $onHand = (float) $this->quantity_on_hand;

        return $reorder > 0 ? $onHand <= $reorder : $onHand <= 0;
    }

    public function isOutOfStock(): bool
    {
        return (float) $this->quantity_on_hand <= 0;
    }

    public function totalValuationCents(): int
    {
        return max(0, (int) round((float) $this->quantity_on_hand * (float) $this->average_unit_cost));
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->where('is_low_stock', true);
    }

    /** @return BelongsTo<Counter, $this> */
    public function counter(): BelongsTo
    {
        return $this->belongsTo(Counter::class);
    }

    /** @return BelongsTo<Ingredient, $this> */
    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }

    /** @return BelongsTo<Vendor, $this> */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /** @return HasMany<StockMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->latest('occurred_at')->latest('id');
    }
}
