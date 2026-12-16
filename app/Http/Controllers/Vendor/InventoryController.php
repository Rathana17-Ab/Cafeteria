<?php

namespace App\Http\Controllers\Vendor;

use App\Enums\CounterOwnershipType;
use App\Enums\MeasurementUnit;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreIngredientRequest;
use App\Http\Requests\Inventory\UpdateIngredientRequest;
use App\Models\Counter;
use App\Models\Ingredient;
use App\Models\InventoryItem;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Vendor;
use App\Services\InventoryService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class InventoryController extends Controller
{
    public function index(Request $request, Vendor $vendor): View
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        Gate::authorize('viewAny', [Ingredient::class, CounterOwnershipType::VendorOperated, $vendor]);

        $vendorCounters = $vendor->counters()
            ->orderBy('name')
            ->get()
            ->filter(fn (Counter $counter): bool => $user->hasCounterAccess($counter))
            ->values();

        $accessibleCounterIds = $vendorCounters->pluck('id')->all();

        $ingredientsQuery = Ingredient::query()
            ->forOwner(CounterOwnershipType::VendorOperated, $vendor->id)
            ->withSum([
                'inventoryItems as total_on_hand' => fn (Builder $q) => $q->whereIn('counter_id', $accessibleCounterIds),
            ], 'quantity_on_hand')
            ->withCount([
                'inventoryItems as low_stock_stations' => fn (Builder $q) => $q
                    ->whereIn('counter_id', $accessibleCounterIds)
                    ->where('is_low_stock', true),
            ]);

        if ($request->filled('search')) {
            $term = '%'.trim($request->string('search')->value()).'%';
            $ingredientsQuery->where(function (Builder $q) use ($term): void {
                $q->where('name', 'like', $term)
                    ->orWhere('sku', 'like', $term)
                    ->orWhere('category', 'like', $term);
            });
        }

        $ingredients = $ingredientsQuery->orderBy('name')->paginate(20)->withQueryString();

        $lowStockItems = $accessibleCounterIds === []
            ? collect()
            : InventoryItem::query()
                ->with(['counter:id,name,slug', 'ingredient:id,name,sku,base_unit'])
                ->where('vendor_id', $vendor->id)
                ->whereIn('counter_id', $accessibleCounterIds)
                ->where('is_low_stock', true)
                ->orderBy('quantity_on_hand')
                ->limit(12)
                ->get();

        $recentMovements = $accessibleCounterIds === []
            ? collect()
            : StockMovement::query()
                ->with(['counter:id,name,slug', 'ingredient:id,name,sku,base_unit', 'recorder:id,name'])
                ->where('vendor_id', $vendor->id)
                ->whereIn('counter_id', $accessibleCounterIds)
                ->latest('occurred_at')
                ->latest('id')
                ->limit(15)
                ->get();

        $canManageCatalog = $user->can('create', [Ingredient::class, CounterOwnershipType::VendorOperated, $vendor]);
        $units = MeasurementUnit::cases();

        $summary = [
            'ingredients' => Ingredient::query()->forOwner(CounterOwnershipType::VendorOperated, $vendor->id)->count(),
            'accessible_counters' => $vendorCounters->count(),
            'low_stock_count' => $lowStockItems->count(),
            'movements_today' => $accessibleCounterIds === []
                ? 0
                : StockMovement::query()
                    ->where('vendor_id', $vendor->id)
                    ->whereIn('counter_id', $accessibleCounterIds)
                    ->whereDate('occurred_at', today())
                    ->count(),
        ];

        return view('vendor.inventory.index', compact(
            'vendor',
            'vendorCounters',
            'ingredients',
            'lowStockItems',
            'recentMovements',
            'canManageCatalog',
            'units',
            'summary',
        ));
    }

    public function storeIngredient(StoreIngredientRequest $request, Vendor $vendor, InventoryService $inventory): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $ingredient = $inventory->createIngredient(CounterOwnershipType::VendorOperated, $vendor->id, [
                'sku' => $validated['sku'],
                'name' => $validated['name'],
                'category' => $validated['category'] ?? null,
                'base_unit' => MeasurementUnit::from((string) $validated['base_unit']),
                'standard_unit_cost' => (int) round((float) $validated['standard_unit_cost']),
                'default_reorder_level' => (float) $validated['default_reorder_level'],
                'is_active' => $request->boolean('is_active', true),
                'notes' => $validated['notes'] ?? null,
            ], $request->user());
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('vendor.inventory.index', $vendor)
            ->with('success', "Ingredient {$ingredient->name} ({$ingredient->sku}) added to {$vendor->name}.");
    }

    public function editIngredient(Vendor $vendor, Ingredient $ingredient): View
    {
        if (! $ingredient->isVendorOwned() || $ingredient->vendor_id !== $vendor->id) {
            abort(404);
        }

        Gate::authorize('update', $ingredient);

        $units = MeasurementUnit::cases();

        return view('vendor.inventory.edit', compact('vendor', 'ingredient', 'units'));
    }

    public function updateIngredient(UpdateIngredientRequest $request, Vendor $vendor, Ingredient $ingredient): RedirectResponse
    {
        if (! $ingredient->isVendorOwned() || $ingredient->vendor_id !== $vendor->id) {
            abort(404);
        }

        $validated = $request->validated();

        try {
            $ingredient->update([
                'sku' => Str::upper(trim((string) $validated['sku'])),
                'name' => trim((string) $validated['name']),
                'category' => isset($validated['category']) && trim((string) $validated['category']) !== ''
                    ? trim((string) $validated['category'])
                    : null,
                'base_unit' => MeasurementUnit::from((string) $validated['base_unit']),
                'standard_unit_cost' => (int) round((float) $validated['standard_unit_cost']),
                'default_reorder_level' => number_format((float) $validated['default_reorder_level'], 3, '.', ''),
                'is_active' => $request->boolean('is_active'),
                'notes' => $validated['notes'] ?? null,
            ]);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('vendor.inventory.index', $vendor)
            ->with('success', "Ingredient {$ingredient->name} updated.");
    }
}
