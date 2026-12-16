<?php

namespace App\Http\Controllers\Counter;

use App\Enums\CounterOwnershipType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Counter\UpsertRecipeRequest;
use App\Models\Counter;
use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\Recipe;
use App\Models\User;
use App\Services\RecipeService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RecipeController extends Controller
{
    public function index(Request $request, Counter $counter): View
    {
        Gate::authorize('viewAny', [Recipe::class, $counter]);

        $menuItems = $counter->menuItems()
            ->with([
                'category:id,name',
                'recipe.ingredients.ingredient:id,sku,name,base_unit,standard_unit_cost',
            ])
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $recipeStats = [
            'dishes' => $counter->menuItems()->count(),
            'with_recipe' => $counter->recipes()->where('is_active', true)->count(),
            'stock_enforced' => $counter->recipes()->where('is_active', true)->where('enforce_stock', true)->count(),
        ];

        $canManageRecipes = $request->user()?->can('manage', [Recipe::class, $counter]) ?? false;

        return view('counter.recipes.index', compact('counter', 'menuItems', 'recipeStats', 'canManageRecipes'));
    }

    public function edit(Request $request, Counter $counter, MenuItem $menuItem, RecipeService $recipes): View
    {
        if ($menuItem->counter_id !== $counter->id) {
            abort(404);
        }

        Gate::authorize('viewAny', [Recipe::class, $counter]);

        $ownership = $counter->ownership_type ?? CounterOwnershipType::UniversityOwned;
        $vendorId = $counter->isVendorOperated() ? $counter->vendor_id : null;

        $recipe = $menuItem->recipe()->with('ingredients.ingredient:id,sku,name,base_unit,standard_unit_cost')->first();
        $ownerIngredients = Ingredient::query()
            ->forOwner($ownership, $vendorId)
            ->active()
            ->orderBy('name')
            ->get(['id', 'sku', 'name', 'base_unit', 'standard_unit_cost']);

        $maxProducibleServings = $recipe !== null ? $recipes->maxProducibleServings($recipe) : null;
        $canManageRecipes = $request->user()?->can('manage', [Recipe::class, $counter]) ?? false;

        return view('counter.recipes.edit', compact(
            'counter',
            'menuItem',
            'recipe',
            'ownerIngredients',
            'maxProducibleServings',
            'canManageRecipes',
        ));
    }

    public function upsert(
        UpsertRecipeRequest $request,
        Counter $counter,
        MenuItem $menuItem,
        RecipeService $recipes,
    ): RedirectResponse {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        $validated = $request->validated();

        /** @var list<array{ingredient_id: int, quantity_required: float|int|string, notes?: string|null}> $lines */
        $lines = [];
        foreach ($validated['ingredients'] as $line) {
            $lines[] = [
                'ingredient_id' => (int) $line['ingredient_id'],
                'quantity_required' => $line['quantity_required'],
                'notes' => isset($line['notes']) ? (string) $line['notes'] : null,
            ];
        }

        try {
            $recipes->upsertRecipe($menuItem, [
                'yield_quantity' => $validated['yield_quantity'],
                'is_active' => $request->boolean('is_active', true),
                'enforce_stock' => $request->boolean('enforce_stock'),
                'auto_disable_menu_item' => $request->boolean('auto_disable_menu_item'),
                'notes' => $validated['notes'] ?? null,
            ], $lines, $user);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('counter.recipes.edit', [$counter, $menuItem])
            ->with('success', "Recipe for {$menuItem->name} saved.");
    }

    public function destroy(Counter $counter, MenuItem $menuItem): RedirectResponse
    {
        if ($menuItem->counter_id !== $counter->id) {
            abort(404);
        }

        $recipe = $menuItem->recipe;
        if (! $recipe instanceof Recipe) {
            return back()->with('error', 'No recipe exists for this dish.');
        }

        Gate::authorize('delete', $recipe);

        $recipe->delete();

        return redirect()
            ->route('counter.recipes.index', $counter)
            ->with('success', "Recipe removed from {$menuItem->name}.");
    }
}
