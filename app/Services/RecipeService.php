<?php

namespace App\Services;

use App\Models\Counter;
use App\Models\Ingredient;
use App\Models\InventoryItem;
use App\Models\MenuItem;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Manages menu item bill-of-materials recipes within counter ownership boundaries.
 */
class RecipeService
{
    /**
     * Create or update a menu item's recipe and sync its ingredient lines atomically.
     *
     * @param  array<string, mixed>  $attributes
     * @param  list<array{ingredient_id: int, quantity_required: float|int|string, notes?: string|null}>  $lines
     */
    public function upsertRecipe(
        MenuItem $menuItem,
        array $attributes,
        array $lines,
        ?User $actor = null,
    ): Recipe {
        if ($menuItem->counter_id === null) {
            throw new DomainException('Menu items must belong to a counter before defining a recipe.');
        }

        if ($lines === []) {
            throw new DomainException('A recipe must include at least one ingredient line.');
        }

        return DB::transaction(function () use ($menuItem, $attributes, $lines, $actor): Recipe {
            $counter = Counter::findOrFail($menuItem->counter_id);

            $seenIds = [];
            foreach ($lines as $line) {
                $ingredientId = (int) $line['ingredient_id'];
                if (isset($seenIds[$ingredientId])) {
                    throw new DomainException('Duplicate ingredients are not allowed in the same recipe.');
                }
                $seenIds[$ingredientId] = true;

                $ingredient = Ingredient::findOrFail($ingredientId);
                if (! $ingredient->matchesCounterOwnership($counter)) {
                    throw new DomainException("Ingredient '{$ingredient->name}' does not belong to this counter's owner.");
                }

                if ((float) $line['quantity_required'] <= 0) {
                    throw new DomainException('Ingredient quantity must be greater than zero.');
                }
            }

            $recipe = Recipe::updateOrCreate(
                ['menu_item_id' => $menuItem->id],
                [
                    'counter_id' => $counter->id,
                    'yield_quantity' => number_format((float) ($attributes['yield_quantity'] ?? 1), 3, '.', ''),
                    'is_active' => (bool) ($attributes['is_active'] ?? true),
                    'enforce_stock' => (bool) ($attributes['enforce_stock'] ?? false),
                    'auto_disable_menu_item' => (bool) ($attributes['auto_disable_menu_item'] ?? false),
                    'notes' => $attributes['notes'] ?? null,
                    'updated_by' => $actor?->id,
                ],
            );

            $recipe->ingredients()->delete();

            foreach ($lines as $line) {
                RecipeIngredient::create([
                    'recipe_id' => $recipe->id,
                    'ingredient_id' => (int) $line['ingredient_id'],
                    'quantity_required' => number_format((float) $line['quantity_required'], 3, '.', ''),
                    'notes' => $line['notes'] ?? null,
                ]);
            }

            return $recipe->fresh(['ingredients.ingredient', 'menuItem', 'counter']) ?? $recipe;
        });
    }

    /**
     * Compute how many whole servings can currently be prepared from on-hand counter stock.
     */
    public function maxProducibleServings(Recipe $recipe): ?int
    {
        $recipe->loadMissing('ingredients');

        if ($recipe->ingredients->isEmpty()) {
            return null;
        }

        $balances = InventoryItem::query()
            ->where('counter_id', $recipe->counter_id)
            ->whereIn('ingredient_id', $recipe->ingredients->pluck('ingredient_id')->all())
            ->pluck('quantity_on_hand', 'ingredient_id');

        $yield = max(0.001, (float) $recipe->yield_quantity);
        $minServings = null;

        foreach ($recipe->ingredients as $line) {
            $perServing = (float) $line->quantity_required / $yield;
            if ($perServing <= 0) {
                continue;
            }

            $onHand = max(0.0, (float) ($balances->get($line->ingredient_id) ?? 0));
            $servings = (int) floor($onHand / $perServing);
            $minServings = $minServings === null ? $servings : min($minServings, $servings);
        }

        return $minServings;
    }
}
