<?php

namespace App\Services;

use App\Enums\CounterOwnershipType;
use App\Enums\InventoryState;
use App\Enums\MeasurementUnit;
use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Models\Counter;
use App\Models\Ingredient;
use App\Models\InventoryItem;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Recipe;
use App\Models\StockMovement;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Manages counter-level ingredient stock balances, receiving, adjustments,
 * wastage/damage write-offs, concurrency-safe order deductions, and cancellation rules.
 */
class InventoryService
{
    public function __construct(
        private readonly NotificationDispatcher $notifications,
    ) {}

    /**
     * Create a new ingredient scoped strictly to university or vendor ownership.
     *
     * @param  array<string, mixed>  $data
     */
    public function createIngredient(
        CounterOwnershipType $ownership,
        ?int $vendorId,
        array $data,
        ?User $actor = null,
    ): Ingredient {
        return Ingredient::create([
            'ownership_type' => $ownership,
            'vendor_id' => $ownership === CounterOwnershipType::VendorOperated ? $vendorId : null,
            'sku' => (string) ($data['sku'] ?? ''),
            'name' => trim((string) ($data['name'] ?? '')),
            'category' => isset($data['category']) && trim((string) $data['category']) !== ''
                ? trim((string) $data['category'])
                : null,
            'base_unit' => $data['base_unit'] ?? MeasurementUnit::Piece,
            'standard_unit_cost' => (int) round((float) ($data['standard_unit_cost'] ?? 0)),
            'default_reorder_level' => (float) ($data['default_reorder_level'] ?? 0),
            'is_active' => (bool) ($data['is_active'] ?? true),
            'notes' => $data['notes'] ?? null,
            'created_by' => $actor?->id,
        ]);
    }

    /**
     * Ensure an inventory balance record exists for a counter + ingredient pair.
     */
    public function ensureInventoryItem(Counter $counter, Ingredient $ingredient, ?float $reorderLevel = null): InventoryItem
    {
        if (! $ingredient->matchesCounterOwnership($counter)) {
            throw new DomainException('Inventory records cannot cross university and vendor ownership boundaries.');
        }

        return InventoryItem::firstOrCreate(
            [
                'counter_id' => $counter->id,
                'ingredient_id' => $ingredient->id,
            ],
            [
                'ownership_type' => $counter->ownership_type ?? CounterOwnershipType::UniversityOwned,
                'vendor_id' => $counter->isVendorOperated() ? $counter->vendor_id : null,
                'quantity_on_hand' => 0,
                'reorder_level' => $reorderLevel ?? (float) $ingredient->default_reorder_level,
                'average_unit_cost' => (int) round((float) $ingredient->standard_unit_cost),
                'is_low_stock' => true,
            ],
        );
    }

    /**
     * Receive new stock at a counter, updating weighted-average unit cost cleanly.
     */
    public function receiveStock(
        Counter $counter,
        Ingredient $ingredient,
        float $quantity,
        int $unitCostCents,
        ?User $actor = null,
        string $reason = 'Stock received',
        ?string $reference = null,
        ?string $notes = null,
        ?int $goodsReceiptId = null,
    ): StockMovement {
        if ($quantity <= 0) {
            throw new DomainException('Received stock quantity must be greater than zero.');
        }

        if ($unitCostCents < 0) {
            throw new DomainException('Unit cost cannot be negative.');
        }

        if (! $ingredient->matchesCounterOwnership($counter)) {
            throw new DomainException('Ingredient ownership does not match this counter.');
        }

        $movement = DB::transaction(function () use (
            $counter,
            $ingredient,
            $quantity,
            $unitCostCents,
            $actor,
            $reason,
            $reference,
            $notes,
            $goodsReceiptId,
        ): StockMovement {
            $item = $this->ensureInventoryItem($counter, $ingredient);
            $locked = InventoryItem::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();

            $before = (float) $locked->quantity_on_hand;
            $after = round($before + $quantity, 3);

            $prevAvg = (float) $locked->average_unit_cost;
            $newAvgCents = $before > 0 && $after > 0
                ? (int) round((($before * $prevAvg) + ($quantity * $unitCostCents)) / $after)
                : $unitCostCents;

            $locked->update([
                'quantity_on_hand' => $this->formatQty($after),
                'average_unit_cost' => $newAvgCents,
                'last_received_at' => now(),
            ]);

            return $this->createMovement(
                item: $locked,
                type: StockMovementType::Receiving,
                quantityDelta: $quantity,
                quantityBefore: $before,
                quantityAfter: $after,
                unitCostCents: $unitCostCents,
                reason: $reason,
                actor: $actor,
                reference: $reference,
                notes: $notes,
                goodsReceiptId: $goodsReceiptId,
            );
        });

        return $movement;
    }

    /**
     * Record manual adjustment, wastage, expired, or damaged stock changes.
     */
    public function recordAdjustment(
        Counter $counter,
        Ingredient $ingredient,
        StockMovementType $type,
        float $quantity,
        string $reason,
        ?User $actor = null,
        ?string $reference = null,
        ?string $notes = null,
    ): StockMovement {
        if (! in_array($type, [
            StockMovementType::AdjustmentIn,
            StockMovementType::AdjustmentOut,
            StockMovementType::Wastage,
            StockMovementType::Expired,
            StockMovementType::Damaged,
        ], true)) {
            throw new DomainException('Unsupported manual inventory adjustment type.');
        }

        if ($quantity <= 0) {
            throw new DomainException('Adjustment quantity must be greater than zero.');
        }

        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new DomainException('A reason is required for stock adjustments and write-offs.');
        }

        $lowStockTriggered = null;

        $movement = DB::transaction(function () use (
            $counter,
            $ingredient,
            $type,
            $quantity,
            $trimmedReason,
            $actor,
            $reference,
            $notes,
            &$lowStockTriggered,
        ): StockMovement {
            $item = $this->ensureInventoryItem($counter, $ingredient);
            $locked = InventoryItem::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();

            $wasLow = $locked->is_low_stock;
            $before = (float) $locked->quantity_on_hand;
            $delta = $type->isInflow() ? $quantity : -$quantity;
            $after = round($before + $delta, 3);

            if (! $type->isInflow() && $after < 0) {
                throw new DomainException("Cannot deduct {$quantity} from {$ingredient->name}; only {$before} available on hand.");
            }

            $locked->update([
                'quantity_on_hand' => $this->formatQty($after),
            ]);
            $locked->refresh();

            if (! $wasLow && $locked->is_low_stock) {
                $lowStockTriggered = $locked;
            }

            return $this->createMovement(
                item: $locked,
                type: $type,
                quantityDelta: $delta,
                quantityBefore: $before,
                quantityAfter: $after,
                unitCostCents: (int) round((float) $locked->average_unit_cost),
                reason: $trimmedReason,
                actor: $actor,
                reference: $reference,
                notes: $notes,
            );
        });

        if ($lowStockTriggered instanceof InventoryItem) {
            $this->notifications->notifyIngredientLowStock($lowStockTriggered);
        }

        return $movement;
    }

    /**
     * Concurrency-safe ingredient deduction for an order's recipe-backed items.
     *
     * Locked deterministically in ascending inventory_item id order inside a DB
     * transaction. Items without active recipes remain completely unaffected.
     */
    public function deductForOrder(Order $order, ?User $actor = null): void
    {
        $lowStockItems = [];
        $disabledMenuItems = [];

        DB::transaction(function () use ($order, $actor, &$lowStockItems, &$disabledMenuItems): void {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->inventory_state !== InventoryState::None) {
                return;
            }

            if ($lockedOrder->counter_id === null) {
                return;
            }

            $counter = Counter::find($lockedOrder->counter_id);
            if ($counter === null) {
                return;
            }

            $orderItems = $lockedOrder->items()
                ->with('menuItem.recipe.ingredients.ingredient')
                ->get();

            /** @var list<array{order_item_id: int, menu_item: MenuItem, recipe: Recipe, ingredient: Ingredient, qty: float}> $consumptions */
            $consumptions = [];
            /** @var array<int, array{ingredient: Ingredient, total_qty: float, enforced_by_menu: string|null}> $totalsByIngredient */
            $totalsByIngredient = [];

            foreach ($orderItems as $orderItem) {
                $menuItem = $orderItem->menuItem;
                $recipe = $menuItem?->recipe;

                if ($menuItem === null || $recipe === null || ! $recipe->is_active || $recipe->ingredients->isEmpty()) {
                    continue;
                }

                $yield = max(0.001, (float) $recipe->yield_quantity);
                $servings = max(1, (int) $orderItem->quantity);

                foreach ($recipe->ingredients as $line) {
                    $ingredient = $line->ingredient;
                    if ($ingredient === null || ! $ingredient->matchesCounterOwnership($counter)) {
                        continue;
                    }

                    $requiredQty = round(((float) $line->quantity_required / $yield) * $servings, 3);
                    if ($requiredQty <= 0) {
                        continue;
                    }

                    $consumptions[] = [
                        'order_item_id' => $orderItem->id,
                        'menu_item' => $menuItem,
                        'recipe' => $recipe,
                        'ingredient' => $ingredient,
                        'qty' => $requiredQty,
                    ];

                    $ingId = $ingredient->id;
                    if (! isset($totalsByIngredient[$ingId])) {
                        $totalsByIngredient[$ingId] = [
                            'ingredient' => $ingredient,
                            'total_qty' => 0.0,
                            'enforced_by_menu' => null,
                        ];
                    }
                    $totalsByIngredient[$ingId]['total_qty'] = round($totalsByIngredient[$ingId]['total_qty'] + $requiredQty, 3);
                    if ($recipe->enforce_stock && $totalsByIngredient[$ingId]['enforced_by_menu'] === null) {
                        $totalsByIngredient[$ingId]['enforced_by_menu'] = $menuItem->name;
                    }
                }
            }

            if ($consumptions === []) {
                return;
            }

            // Ensure inventory item rows exist, then lock deterministically by ascending ID to avoid deadlocks.
            $itemIds = [];
            foreach ($totalsByIngredient as $ingId => $info) {
                $itemIds[$ingId] = $this->ensureInventoryItem($counter, $info['ingredient'])->id;
            }

            $lockedItems = InventoryItem::query()
                ->whereIn('id', array_values($itemIds))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('ingredient_id');

            // Enforce stock check before recording any movement.
            foreach ($totalsByIngredient as $ingId => $info) {
                if ($info['enforced_by_menu'] === null) {
                    continue;
                }

                /** @var InventoryItem $lockedItem */
                $lockedItem = $lockedItems->get($ingId);
                if ((float) $lockedItem->quantity_on_hand < $info['total_qty']) {
                    throw new DomainException(
                        "Insufficient stock of {$info['ingredient']->name} to prepare {$info['enforced_by_menu']}."
                    );
                }
            }

            // Record itemized deductions and update balances.
            foreach ($consumptions as $entry) {
                $ingId = $entry['ingredient']->id;
                /** @var InventoryItem $lockedItem */
                $lockedItem = $lockedItems->get($ingId);

                $alreadyDeducted = StockMovement::query()
                    ->where('order_item_id', $entry['order_item_id'])
                    ->where('ingredient_id', $ingId)
                    ->where('type', StockMovementType::SaleDeduction->value)
                    ->exists();

                if ($alreadyDeducted) {
                    continue;
                }

                $wasLow = $lockedItem->is_low_stock;
                $before = (float) $lockedItem->quantity_on_hand;
                $after = round($before - $entry['qty'], 3);

                $lockedItem->update([
                    'quantity_on_hand' => $this->formatQty($after),
                ]);
                $lockedItem->refresh();

                if (! $wasLow && $lockedItem->is_low_stock) {
                    $lowStockItems[$lockedItem->id] = $lockedItem;
                }

                $this->createMovement(
                    item: $lockedItem,
                    type: StockMovementType::SaleDeduction,
                    quantityDelta: -$entry['qty'],
                    quantityBefore: $before,
                    quantityAfter: $after,
                    unitCostCents: (int) round((float) $lockedItem->average_unit_cost),
                    reason: "Order #{$lockedOrder->reference_no} ({$entry['menu_item']->name})",
                    actor: $actor,
                    orderId: $lockedOrder->id,
                    orderItemId: $entry['order_item_id'],
                    reference: $lockedOrder->reference_no,
                );

                // Auto-disable menu item when stock drops below 1 serving if opted in.
                if ($entry['recipe']->auto_disable_menu_item && $entry['menu_item']->is_available) {
                    $recipeLine = $entry['recipe']->ingredients->firstWhere('ingredient_id', $ingId);
                    $qtyRequired = $recipeLine !== null ? (float) $recipeLine->quantity_required : 0.0;
                    $perServing = round(
                        $qtyRequired / max(0.001, (float) $entry['recipe']->yield_quantity),
                        3,
                    );
                    if ($after <= 0 || ($perServing > 0 && $after < $perServing)) {
                        $entry['menu_item']->update(['is_available' => false]);
                        $disabledMenuItems[$entry['menu_item']->id] = $entry['menu_item'];
                    }
                }
            }

            $lockedOrder->forceFill([
                'inventory_state' => InventoryState::Deducted,
                'inventory_deducted_at' => now(),
            ])->save();
        });

        foreach ($lowStockItems as $item) {
            $this->notifications->notifyIngredientLowStock($item);
        }

        foreach ($disabledMenuItems as $menuItem) {
            $this->notifications->notifyStockAlert($menuItem, 'out_of_stock');
        }
    }

    /**
     * Handle inventory on order cancellation according to strict food-safety rules:
     * - Cancelled BEFORE kitchen prep (`Pending`): unused ingredients return to stock.
     * - Cancelled DURING or AFTER preparation (`Preparing` / `Ready` / `Completed`):
     *   NEVER returns prepared or consumed food to available stock; marks wastage_logged.
     */
    public function handleOrderCancellation(Order $order, OrderStatus $previousStatus, ?User $actor = null): void
    {
        DB::transaction(function () use ($order, $previousStatus, $actor): void {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->inventory_state !== InventoryState::Deducted) {
                return;
            }

            if ($previousStatus !== OrderStatus::Pending) {
                $lockedOrder->forceFill([
                    'inventory_state' => InventoryState::WastageLogged,
                ])->save();

                return;
            }

            $deductions = StockMovement::query()
                ->where('order_id', $lockedOrder->id)
                ->where('type', StockMovementType::SaleDeduction->value)
                ->orderBy('inventory_item_id')
                ->get();

            if ($deductions->isEmpty()) {
                return;
            }

            $lockedItems = InventoryItem::query()
                ->whereIn('id', $deductions->pluck('inventory_item_id')->unique()->all())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($deductions as $deduction) {
                $alreadyRestocked = StockMovement::query()
                    ->where('order_item_id', $deduction->order_item_id)
                    ->where('ingredient_id', $deduction->ingredient_id)
                    ->where('type', StockMovementType::SaleReversalRestock->value)
                    ->exists();

                if ($alreadyRestocked) {
                    continue;
                }

                /** @var InventoryItem|null $lockedItem */
                $lockedItem = $lockedItems->get($deduction->inventory_item_id);
                if ($lockedItem === null) {
                    continue;
                }

                $restoreQty = abs((float) $deduction->quantity_delta);
                $before = (float) $lockedItem->quantity_on_hand;
                $after = round($before + $restoreQty, 3);

                $lockedItem->update([
                    'quantity_on_hand' => $this->formatQty($after),
                ]);

                $this->createMovement(
                    item: $lockedItem,
                    type: StockMovementType::SaleReversalRestock,
                    quantityDelta: $restoreQty,
                    quantityBefore: $before,
                    quantityAfter: $after,
                    unitCostCents: (int) round((float) $deduction->unit_cost),
                    reason: "Order #{$lockedOrder->reference_no} cancelled before prep",
                    actor: $actor,
                    orderId: $lockedOrder->id,
                    orderItemId: $deduction->order_item_id,
                    reference: $lockedOrder->reference_no,
                );
            }

            $lockedOrder->forceFill([
                'inventory_state' => InventoryState::Restocked,
            ])->save();
        });
    }

    public function createMovement(
        InventoryItem $item,
        StockMovementType $type,
        float $quantityDelta,
        float $quantityBefore,
        float $quantityAfter,
        int $unitCostCents,
        string $reason,
        ?User $actor = null,
        ?int $orderId = null,
        ?int $orderItemId = null,
        ?int $stockTransferId = null,
        ?int $stockCountId = null,
        ?int $goodsReceiptId = null,
        ?string $reference = null,
        ?string $notes = null,
    ): StockMovement {
        $totalCost = (int) round(abs($quantityDelta) * max(0, $unitCostCents));

        return StockMovement::create([
            'movement_code' => $this->generateMovementCode(),
            'inventory_item_id' => $item->id,
            'counter_id' => $item->counter_id,
            'ingredient_id' => $item->ingredient_id,
            'ownership_type' => $item->ownership_type ?? CounterOwnershipType::UniversityOwned,
            'vendor_id' => $item->vendor_id,
            'type' => $type,
            'quantity_delta' => $this->formatQty($quantityDelta),
            'quantity_before' => $this->formatQty($quantityBefore),
            'quantity_after' => $this->formatQty($quantityAfter),
            'unit_cost' => $unitCostCents,
            'total_cost' => $totalCost,
            'order_id' => $orderId,
            'order_item_id' => $orderItemId,
            'stock_transfer_id' => $stockTransferId,
            'stock_count_id' => $stockCountId,
            'goods_receipt_id' => $goodsReceiptId,
            'reference' => $reference !== null && trim($reference) !== '' ? trim($reference) : null,
            'reason' => trim($reason),
            'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
            'recorded_by' => $actor?->id,
            'occurred_at' => now(),
        ]);
    }

    public function generateMovementCode(): string
    {
        return $this->nextSequentialCode(StockMovement::class, 'movement_code', 'STK', 6);
    }

    /**
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $modelClass
     */
    public function nextSequentialCode(string $modelClass, string $column, string $prefixToken, int $padLength = 4): string
    {
        $year = now()->format('Y');
        $prefix = "{$prefixToken}-{$year}-";

        $codes = $modelClass::query()
            ->where($column, 'like', "{$prefix}%")
            ->pluck($column);

        $maxNumber = 0;
        foreach ($codes as $code) {
            if (is_string($code) && preg_match('/^[A-Z]+-\d{4}-(\d+)$/', $code, $matches) === 1) {
                $maxNumber = max($maxNumber, (int) $matches[1]);
            }
        }

        $nextNumber = $maxNumber + 1;

        do {
            $candidate = $prefix.str_pad((string) $nextNumber, $padLength, '0', STR_PAD_LEFT);
            $nextNumber++;
        } while ($modelClass::query()->where($column, $candidate)->exists());

        return $candidate;
    }

    private function formatQty(float $qty): string
    {
        return number_format($qty, 3, '.', '');
    }
}
