<?php

namespace App\Http\Controllers\Counter;

use App\Enums\CounterOwnershipType;
use App\Enums\StockMovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Counter\ApproveStockCountRequest;
use App\Http\Requests\Counter\ReceiveStockRequest;
use App\Http\Requests\Counter\StoreStockAdjustmentRequest;
use App\Http\Requests\Counter\StoreStockCountRequest;
use App\Http\Requests\Counter\StoreStockTransferRequest;
use App\Http\Requests\Counter\UpdateStockCountRequest;
use App\Models\Counter;
use App\Models\Ingredient;
use App\Models\InventoryItem;
use App\Models\StockCount;
use App\Models\StockTransfer;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\StockCountService;
use App\Services\StockTransferService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class InventoryController extends Controller
{
    public function index(Request $request, Counter $counter): View
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        Gate::authorize('viewAny', [InventoryItem::class, $counter]);

        $ownership = $counter->ownership_type ?? CounterOwnershipType::UniversityOwned;
        $vendorId = $counter->isVendorOperated() ? $counter->vendor_id : null;

        $itemsQuery = $counter->inventoryItems()
            ->with('ingredient:id,sku,name,category,base_unit,standard_unit_cost,is_active')
            ->join('ingredients', 'ingredients.id', '=', 'inventory_items.ingredient_id')
            ->select('inventory_items.*');

        if ($request->filled('search')) {
            $term = '%'.trim($request->string('search')->value()).'%';
            $itemsQuery->where(function (Builder $q) use ($term): void {
                $q->where('ingredients.name', 'like', $term)
                    ->orWhere('ingredients.sku', 'like', $term)
                    ->orWhere('ingredients.category', 'like', $term);
            });
        }

        if ($request->boolean('low_stock')) {
            $itemsQuery->where('inventory_items.is_low_stock', true);
        }

        $inventoryItems = $itemsQuery->orderBy('ingredients.name')->paginate(20)->withQueryString();

        $ownerIngredients = Ingredient::query()
            ->forOwner($ownership, $vendorId)
            ->active()
            ->orderBy('name')
            ->get(['id', 'sku', 'name', 'base_unit', 'standard_unit_cost', 'default_reorder_level']);

        $transferTargets = Counter::query()
            ->whereKeyNot($counter->id)
            ->where('ownership_type', $ownership->value)
            ->when(
                $ownership === CounterOwnershipType::VendorOperated && $vendorId !== null,
                fn (Builder $q) => $q->where('vendor_id', $vendorId),
                fn (Builder $q) => $q->whereNull('vendor_id'),
            )
            ->orderBy('name')
            ->get()
            ->filter(fn (Counter $target): bool => $user->can('create', [StockTransfer::class, $counter, $target]))
            ->values();

        $recentMovements = $counter->stockMovements()
            ->with(['ingredient:id,sku,name,base_unit', 'recorder:id,name', 'order:id,reference_no'])
            ->latest('occurred_at')
            ->latest('id')
            ->limit(20)
            ->get();

        $recentTransfers = StockTransfer::query()
            ->with(['ingredient:id,sku,name,base_unit', 'fromCounter:id,name', 'toCounter:id,name', 'initiator:id,name'])
            ->where(function (Builder $q) use ($counter): void {
                $q->where('from_counter_id', $counter->id)
                    ->orWhere('to_counter_id', $counter->id);
            })
            ->latest('completed_at')
            ->latest('id')
            ->limit(10)
            ->get();

        $allCounterItems = $counter->inventoryItems()->get(['quantity_on_hand', 'average_unit_cost', 'is_low_stock']);
        $totalStockValueCents = (int) round($allCounterItems->sum(
            fn (InventoryItem $item): float => max(0.0, (float) $item->quantity_on_hand) * (float) $item->average_unit_cost,
        ));

        $summary = [
            'tracked_items' => $allCounterItems->count(),
            'low_stock_count' => $allCounterItems->where('is_low_stock', true)->count(),
            'stock_value_cents' => $totalStockValueCents,
            'open_counts' => $counter->stockCounts()->where('status', '!=', 'approved')->count(),
        ];

        $canReceive = $user->can('receive', [InventoryItem::class, $counter]);
        $canAdjust = $user->can('adjust', [InventoryItem::class, $counter]);
        $canRecordLoss = $user->can('recordLoss', [InventoryItem::class, $counter]);
        $canTransfer = $user->can('create', [StockTransfer::class, $counter]) && $transferTargets->isNotEmpty();

        $adjustmentTypes = $canAdjust
            ? [
                StockMovementType::AdjustmentIn,
                StockMovementType::AdjustmentOut,
                StockMovementType::Wastage,
                StockMovementType::Expired,
                StockMovementType::Damaged,
            ]
            : [
                StockMovementType::Wastage,
                StockMovementType::Expired,
                StockMovementType::Damaged,
            ];

        return view('counter.inventory.index', compact(
            'counter',
            'inventoryItems',
            'ownerIngredients',
            'transferTargets',
            'recentMovements',
            'recentTransfers',
            'summary',
            'canReceive',
            'canAdjust',
            'canRecordLoss',
            'canTransfer',
            'adjustmentTypes',
        ));
    }

    public function receive(ReceiveStockRequest $request, Counter $counter, InventoryService $inventory): RedirectResponse
    {
        $validated = $request->validated();
        $ingredient = Ingredient::findOrFail((int) $validated['ingredient_id']);
        $unitCostCents = isset($validated['unit_cost']) && $validated['unit_cost'] !== ''
            ? (int) round((float) $validated['unit_cost'])
            : (int) round((float) $ingredient->standard_unit_cost);

        try {
            $movement = $inventory->receiveStock(
                counter: $counter,
                ingredient: $ingredient,
                quantity: (float) $validated['quantity'],
                unitCostCents: $unitCostCents,
                actor: $request->user(),
                reason: ! empty($validated['reason']) ? (string) $validated['reason'] : 'Manual stock receiving',
                reference: $validated['reference'] ?? null,
                notes: $validated['notes'] ?? null,
            );

            if (isset($validated['reorder_level']) && $validated['reorder_level'] !== '') {
                $movement->inventoryItem?->update([
                    'reorder_level' => number_format((float) $validated['reorder_level'], 3, '.', ''),
                ]);
            }
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('counter.inventory.index', $counter)
            ->with('success', "Received {$validated['quantity']} {$ingredient->base_unit->shortLabel()} of {$ingredient->name}.");
    }

    public function adjust(StoreStockAdjustmentRequest $request, Counter $counter, InventoryService $inventory): RedirectResponse
    {
        $validated = $request->validated();
        $ingredient = Ingredient::findOrFail((int) $validated['ingredient_id']);
        $type = StockMovementType::from((string) $validated['type']);

        try {
            $inventory->recordAdjustment(
                counter: $counter,
                ingredient: $ingredient,
                type: $type,
                quantity: (float) $validated['quantity'],
                reason: (string) $validated['reason'],
                actor: $request->user(),
                reference: $validated['reference'] ?? null,
                notes: $validated['notes'] ?? null,
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('counter.inventory.index', $counter)
            ->with('success', "{$type->label()} recorded for {$ingredient->name}.");
    }

    public function transfer(StoreStockTransferRequest $request, Counter $counter, StockTransferService $transfers): RedirectResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        $validated = $request->validated();
        $toCounter = Counter::findOrFail((int) $validated['to_counter_id']);
        $ingredient = Ingredient::findOrFail((int) $validated['ingredient_id']);

        try {
            $transfer = $transfers->transfer(
                fromCounter: $counter,
                toCounter: $toCounter,
                ingredient: $ingredient,
                quantity: (float) $validated['quantity'],
                reason: (string) $validated['reason'],
                actor: $user,
                notes: $validated['notes'] ?? null,
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('counter.inventory.index', $counter)
            ->with('success', "Transfer {$transfer->transfer_code} sent to {$toCounter->name}.");
    }

    public function countsIndex(Counter $counter): View
    {
        Gate::authorize('viewAny', [StockCount::class, $counter]);

        $counts = $counter->stockCounts()
            ->with(['counterStaff:id,name', 'approver:id,name'])
            ->withCount('items')
            ->latest('created_at')
            ->latest('id')
            ->paginate(15);

        $hasInventoryItems = $counter->inventoryItems()->exists();

        return view('counter.inventory.counts.index', compact('counter', 'counts', 'hasInventoryItems'));
    }

    public function storeCount(StoreStockCountRequest $request, Counter $counter, StockCountService $countService): RedirectResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        $validated = $request->validated();

        try {
            $sheet = $countService->createCountSheet($counter, $user, $validated['notes'] ?? null);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('counter.inventory.counts.show', [$counter, $sheet])
            ->with('success', "Stock count sheet {$sheet->count_code} initialized.");
    }

    public function showCount(Counter $counter, StockCount $stockCount): View
    {
        if ($stockCount->counter_id !== $counter->id) {
            abort(404);
        }

        Gate::authorize('view', $stockCount);

        $stockCount->load([
            'counterStaff:id,name',
            'approver:id,name',
            'items.ingredient:id,sku,name,base_unit',
        ]);

        return view('counter.inventory.counts.show', compact('counter', 'stockCount'));
    }

    public function updateCount(
        UpdateStockCountRequest $request,
        Counter $counter,
        StockCount $stockCount,
        StockCountService $countService,
    ): RedirectResponse {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        $validated = $request->validated();

        /** @var array<int, float|int|string> $quantities */
        $quantities = [];
        foreach ($validated['quantities'] as $inventoryItemId => $qty) {
            $quantities[(int) $inventoryItemId] = $qty;
        }

        try {
            $countService->recordCounts(
                count: $stockCount,
                countedByInventoryItemId: $quantities,
                actor: $user,
                markCompleted: $request->boolean('mark_completed', true),
                notes: $validated['notes'] ?? null,
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('counter.inventory.counts.show', [$counter, $stockCount])
            ->with('success', "Physical counts saved on {$stockCount->count_code}.");
    }

    public function approveCount(
        ApproveStockCountRequest $request,
        Counter $counter,
        StockCount $stockCount,
        StockCountService $countService,
    ): RedirectResponse {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        $validated = $request->validated();

        try {
            $countService->approveAndPost($stockCount, $user, $validated['notes'] ?? null);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('counter.inventory.counts.show', [$counter, $stockCount])
            ->with('success', "Stock count {$stockCount->count_code} approved and posted to inventory.");
    }
}
