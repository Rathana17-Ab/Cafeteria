<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CounterOwnershipType;
use App\Enums\MeasurementUnit;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreIngredientRequest;
use App\Http\Requests\Inventory\UpdateIngredientRequest;
use App\Models\Counter;
use App\Models\Ingredient;
use App\Models\InventoryItem;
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

class IngredientController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        Gate::authorize('manage-university-inventory');

        $requestedOwnership = $request->string('ownership')->value();
        $showVendorScope = $user->isSuperAdmin() && $requestedOwnership === CounterOwnershipType::VendorOperated->value;
        $selectedVendorId = $showVendorScope && $request->filled('vendor_id')
            ? $request->integer('vendor_id')
            : null;

        $ingredientsQuery = Ingredient::query()
            ->with('vendor:id,name,slug')
            ->withSum('inventoryItems as total_on_hand', 'quantity_on_hand')
            ->withCount(['inventoryItems as low_stock_stations' => fn (Builder $q) => $q->where('is_low_stock', true)]);

        if ($showVendorScope) {
            $ingredientsQuery->where('ownership_type', CounterOwnershipType::VendorOperated->value);
            if ($selectedVendorId !== null) {
                $ingredientsQuery->where('vendor_id', $selectedVendorId);
            }
        } else {
            $ingredientsQuery
                ->where('ownership_type', CounterOwnershipType::UniversityOwned->value)
                ->whereNull('vendor_id');
        }

        if ($request->filled('search')) {
            $term = '%'.trim($request->string('search')->value()).'%';
            $ingredientsQuery->where(function (Builder $q) use ($term): void {
                $q->where('name', 'like', $term)
                    ->orWhere('sku', 'like', $term)
                    ->orWhere('category', 'like', $term);
            });
        }

        if ($request->filled('category')) {
            $ingredientsQuery->where('category', $request->string('category')->value());
        }

        if ($request->boolean('low_stock')) {
            $ingredientsQuery->whereHas('inventoryItems', fn (Builder $q) => $q->where('is_low_stock', true));
        }

        $ingredients = $ingredientsQuery->orderBy('name')->paginate(20)->withQueryString();

        $universityCounters = Counter::query()
            ->where('ownership_type', CounterOwnershipType::UniversityOwned->value)
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'status']);

        $lowStockItemsQuery = InventoryItem::query()
            ->with(['counter:id,name,slug', 'ingredient:id,name,sku,base_unit'])
            ->where('is_low_stock', true);

        if ($showVendorScope) {
            $lowStockItemsQuery->where('ownership_type', CounterOwnershipType::VendorOperated->value);
            if ($selectedVendorId !== null) {
                $lowStockItemsQuery->where('vendor_id', $selectedVendorId);
            }
        } else {
            $lowStockItemsQuery
                ->where('ownership_type', CounterOwnershipType::UniversityOwned->value)
                ->whereNull('vendor_id');
        }

        $lowStockAlerts = $lowStockItemsQuery->orderBy('quantity_on_hand')->limit(12)->get();

        $summary = [
            'ingredients' => Ingredient::query()
                ->where('ownership_type', CounterOwnershipType::UniversityOwned->value)
                ->count(),
            'active_ingredients' => Ingredient::query()
                ->where('ownership_type', CounterOwnershipType::UniversityOwned->value)
                ->where('is_active', true)
                ->count(),
            'low_stock_count' => InventoryItem::query()
                ->where('ownership_type', CounterOwnershipType::UniversityOwned->value)
                ->where('is_low_stock', true)
                ->count(),
            'university_counters' => $universityCounters->count(),
        ];

        $categories = Ingredient::query()
            ->where('ownership_type', $showVendorScope
                ? CounterOwnershipType::VendorOperated->value
                : CounterOwnershipType::UniversityOwned->value)
            ->whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $vendors = $user->isSuperAdmin()
            ? Vendor::query()->orderBy('name')->get(['id', 'name', 'slug'])
            : collect();

        return view('admin.inventory.index', compact(
            'ingredients',
            'universityCounters',
            'lowStockAlerts',
            'summary',
            'categories',
            'vendors',
            'showVendorScope',
            'selectedVendorId',
        ));
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        Gate::authorize('create', [Ingredient::class, CounterOwnershipType::UniversityOwned, null]);

        $units = MeasurementUnit::cases();
        $vendors = $user->isSuperAdmin()
            ? Vendor::query()->orderBy('name')->get(['id', 'name', 'slug'])
            : collect();

        return view('admin.inventory.create', compact('units', 'vendors'));
    }

    public function store(StoreIngredientRequest $request, InventoryService $inventory): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $ownership = isset($validated['ownership_type'])
            ? CounterOwnershipType::from((string) $validated['ownership_type'])
            : CounterOwnershipType::UniversityOwned;
        $vendorId = $ownership === CounterOwnershipType::VendorOperated && ! empty($validated['vendor_id'])
            ? (int) $validated['vendor_id']
            : null;

        try {
            $ingredient = $inventory->createIngredient($ownership, $vendorId, [
                'sku' => $validated['sku'],
                'name' => $validated['name'],
                'category' => $validated['category'] ?? null,
                'base_unit' => MeasurementUnit::from((string) $validated['base_unit']),
                'standard_unit_cost' => (int) round((float) $validated['standard_unit_cost']),
                'default_reorder_level' => (float) $validated['default_reorder_level'],
                'is_active' => $request->boolean('is_active', true),
                'notes' => $validated['notes'] ?? null,
            ], $user);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.inventory.index', $ingredient->isVendorOwned()
                ? ['ownership' => CounterOwnershipType::VendorOperated->value, 'vendor_id' => $ingredient->vendor_id]
                : [])
            ->with('success', "Ingredient {$ingredient->name} ({$ingredient->sku}) created.");
    }

    public function edit(Ingredient $ingredient): View
    {
        Gate::authorize('update', $ingredient);

        $units = MeasurementUnit::cases();

        return view('admin.inventory.edit', compact('ingredient', 'units'));
    }

    public function update(UpdateIngredientRequest $request, Ingredient $ingredient): RedirectResponse
    {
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
            ->route('admin.inventory.index', $ingredient->isVendorOwned()
                ? ['ownership' => CounterOwnershipType::VendorOperated->value, 'vendor_id' => $ingredient->vendor_id]
                : [])
            ->with('success', "Ingredient {$ingredient->name} updated.");
    }
}
