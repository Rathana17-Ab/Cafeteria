<?php

namespace App\Models;

use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecipeIngredient extends Model
{
    protected $fillable = [
        'recipe_id',
        'ingredient_id',
        'quantity_required',
        'notes',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'quantity_required' => 'decimal:3',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $line): void {
            if ((float) $line->quantity_required <= 0) {
                throw new DomainException('Recipe ingredient quantity must be greater than zero.');
            }

            $recipe = $line->relationLoaded('recipe')
                ? $line->recipe
                : Recipe::with('counter')->find($line->recipe_id);
            $ingredient = $line->relationLoaded('ingredient')
                ? $line->ingredient
                : Ingredient::find($line->ingredient_id);

            $counter = $recipe?->counter;

            if ($counter !== null && $ingredient !== null && ! $ingredient->matchesCounterOwnership($counter)) {
                throw new DomainException('Recipe ingredients must belong to the same ownership boundary as the counter.');
            }
        });
    }

    /** @return BelongsTo<Recipe, $this> */
    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }

    /** @return BelongsTo<Ingredient, $this> */
    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }
}
