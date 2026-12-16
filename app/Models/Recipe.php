<?php

namespace App\Models;

use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Recipe extends Model
{
    protected $fillable = [
        'menu_item_id',
        'counter_id',
        'yield_quantity',
        'is_active',
        'enforce_stock',
        'auto_disable_menu_item',
        'notes',
        'updated_by',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'yield_quantity' => 'decimal:3',
        'is_active' => 'boolean',
        'enforce_stock' => 'boolean',
        'auto_disable_menu_item' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $recipe): void {
            if ((float) $recipe->yield_quantity <= 0) {
                throw new DomainException('Recipe yield quantity must be greater than zero.');
            }

            $menuItem = $recipe->relationLoaded('menuItem')
                ? $recipe->menuItem
                : MenuItem::find($recipe->menu_item_id);

            if ($menuItem !== null && $menuItem->counter_id !== null) {
                $recipe->counter_id = $menuItem->counter_id;
            }
        });
    }

    public function estimatedUnitCostCents(): int
    {
        $this->loadMissing('ingredients.ingredient');
        $yield = max(0.001, (float) $this->yield_quantity);
        $total = 0.0;

        foreach ($this->ingredients as $line) {
            $ingredient = $line->ingredient;
            $unitCost = $ingredient !== null ? (float) $ingredient->standard_unit_cost : 0.0;
            $total += ((float) $line->quantity_required / $yield) * $unitCost;
        }

        return (int) round($total);
    }

    /** @return BelongsTo<MenuItem, $this> */
    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class);
    }

    /** @return BelongsTo<Counter, $this> */
    public function counter(): BelongsTo
    {
        return $this->belongsTo(Counter::class);
    }

    /** @return BelongsTo<User, $this> */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** @return HasMany<RecipeIngredient, $this> */
    public function ingredients(): HasMany
    {
        return $this->hasMany(RecipeIngredient::class);
    }
}
