<?php

namespace App\Services;

use App\Enums\CounterOwnershipType;
use App\Enums\StockCountStatus;
use App\Enums\StockMovementType;
use App\Models\Counter;
use App\Models\InventoryItem;
use App\Models\StockCount;
use App\Models\StockCountItem;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Manages physical stock counts, system-vs-counted variance tracking, and manager approval.
 */
class StockCountService
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly NotificationDispatcher $notifications,
    ) {}

    public function createCountSheet(Counter $counter, User $actor, ?string $notes = null): StockCount
    {
        return DB::transaction(function () use ($counter, $actor, $notes): StockCount {
            $items = $counter->inventoryItems()->orderBy('ingredient_id')->get();
            if ($items->isEmpty()) {
                throw new DomainException('No inventory items exist at this counter to count yet.');
            }

            $count = StockCount::create([
                'count_code' => $this->inventory->nextSequentialCode(StockCount::class, 'count_code', 'CNT', 4),
                'counter_id' => $counter->id,
                'ownership_type' => $counter->ownership_type ?? CounterOwnershipType::UniversityOwned,
                'vendor_id' => $counter->isVendorOperated() ? $counter->vendor_id : null,
                'status' => StockCountStatus::Draft,
                'counted_by' => $actor->id,
                'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
            ]);

            foreach ($items as $item) {
                StockCountItem::create([
                    'stock_count_id' => $count->id,
                    'inventory_item_id' => $item->id,
                    'ingredient_id' => $item->ingredient_id,
                    'system_quantity' => $item->quantity_on_hand,
                    'counted_quantity' => $item->quantity_on_hand,
                    'unit_cost' => $item->average_unit_cost,
                ]);
            }

            return $count->fresh(['items.ingredient', 'counter']) ?? $count;
        });
    }

    /**
     * Save physical counted quantities onto a draft or completed (pre-approval) count sheet.
     *
     * @param  array<int, float|int|string>  $countedByInventoryItemId
     */
    public function recordCounts(
        StockCount $count,
        array $countedByInventoryItemId,
        User $actor,
        bool $markCompleted = true,
        ?string $notes = null,
    ): StockCount {
        return DB::transaction(function () use ($count, $countedByInventoryItemId, $actor, $markCompleted, $notes): StockCount {
            $locked = StockCount::query()->whereKey($count->id)->lockForUpdate()->firstOrFail();

            if ($locked->isApproved()) {
                throw new DomainException('Approved stock counts are locked and cannot be modified.');
            }

            $lines = $locked->items()->get();
            foreach ($lines as $line) {
                if (! array_key_exists($line->inventory_item_id, $countedByInventoryItemId)) {
                    continue;
                }

                $counted = (float) $countedByInventoryItemId[$line->inventory_item_id];
                if ($counted < 0) {
                    throw new DomainException('Counted quantity cannot be negative.');
                }

                $line->update([
                    'counted_quantity' => number_format($counted, 3, '.', ''),
                ]);
            }

            $locked->update([
                'status' => $markCompleted ? StockCountStatus::Completed : StockCountStatus::Draft,
                'counted_by' => $actor->id,
                'counted_at' => $markCompleted ? now() : $locked->counted_at,
                'notes' => $notes !== null ? (trim($notes) !== '' ? trim($notes) : null) : $locked->notes,
            ]);

            return $locked->fresh(['items.ingredient', 'counter']) ?? $locked;
        });
    }

    /**
     * Approve a completed physical count, posting immutable variance movements to inventory.
     */
    public function approveAndPost(StockCount $count, User $approver, ?string $notes = null): StockCount
    {
        $lowStockItems = [];

        $approved = DB::transaction(function () use ($count, $approver, $notes, &$lowStockItems): StockCount {
            $locked = StockCount::query()->whereKey($count->id)->lockForUpdate()->firstOrFail();
            $counter = $locked->counter;

            if (! $approver->isCounterAdmin($counter)) {
                throw new DomainException('Only counter managers or administrators can approve stock counts.');
            }

            if ($locked->isApproved()) {
                throw new DomainException('This stock count has already been approved and posted.');
            }

            $lines = $locked->items()->orderBy('inventory_item_id')->get();
            $lockedItems = InventoryItem::query()
                ->whereIn('id', $lines->pluck('inventory_item_id')->all())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($lines as $line) {
                /** @var InventoryItem|null $item */
                $item = $lockedItems->get($line->inventory_item_id);
                if ($item === null) {
                    continue;
                }

                $wasLow = $item->is_low_stock;
                $before = (float) $item->quantity_on_hand;
                $counted = (float) $line->counted_quantity;
                $delta = round($counted - $before, 3);

                $item->update([
                    'quantity_on_hand' => number_format($counted, 3, '.', ''),
                    'last_counted_at' => now(),
                ]);
                $item->refresh();

                if (! $wasLow && $item->is_low_stock) {
                    $lowStockItems[$item->id] = $item;
                }

                if ($delta !== 0.0) {
                    $this->inventory->createMovement(
                        item: $item,
                        type: StockMovementType::CountVariance,
                        quantityDelta: $delta,
                        quantityBefore: $before,
                        quantityAfter: $counted,
                        unitCostCents: (int) round((float) $item->average_unit_cost),
                        reason: "Physical stock count variance ({$locked->count_code})",
                        actor: $approver,
                        stockCountId: $locked->id,
                        reference: $locked->count_code,
                        notes: $notes,
                    );
                }
            }

            $locked->update([
                'status' => StockCountStatus::Approved,
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : $locked->notes,
            ]);

            return $locked->fresh(['items.ingredient', 'counter', 'movements']) ?? $locked;
        });

        foreach ($lowStockItems as $item) {
            $this->notifications->notifyIngredientLowStock($item);
        }

        return $approved;
    }
}
