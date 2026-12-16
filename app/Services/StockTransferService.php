<?php

namespace App\Services;

use App\Enums\CounterOwnershipType;
use App\Enums\StockMovementType;
use App\Enums\StockTransferStatus;
use App\Models\Counter;
use App\Models\Ingredient;
use App\Models\InventoryItem;
use App\Models\StockTransfer;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Atomically transfers ingredient stock between two counters within the same ownership boundary.
 */
class StockTransferService
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly NotificationDispatcher $notifications,
    ) {}

    public function transfer(
        Counter $fromCounter,
        Counter $toCounter,
        Ingredient $ingredient,
        float $quantity,
        string $reason,
        User $actor,
        ?string $notes = null,
    ): StockTransfer {
        if ($fromCounter->id === $toCounter->id) {
            throw new DomainException('Source and destination counters must be different.');
        }

        if ($quantity <= 0) {
            throw new DomainException('Transfer quantity must be greater than zero.');
        }

        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new DomainException('A transfer reason is required.');
        }

        if (! $ingredient->matchesCounterOwnership($fromCounter) || ! $ingredient->matchesCounterOwnership($toCounter)) {
            throw new DomainException('Stock transfers cannot cross university and vendor ownership boundaries.');
        }

        $lowStockTriggered = null;

        $transfer = DB::transaction(function () use (
            $fromCounter,
            $toCounter,
            $ingredient,
            $quantity,
            $trimmedReason,
            $actor,
            $notes,
            &$lowStockTriggered,
        ): StockTransfer {
            $source = $this->inventory->ensureInventoryItem($fromCounter, $ingredient);
            $dest = $this->inventory->ensureInventoryItem($toCounter, $ingredient);

            $locked = InventoryItem::query()
                ->whereIn('id', [$source->id, $dest->id])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            /** @var InventoryItem $lockedSource */
            $lockedSource = $locked->get($source->id);
            /** @var InventoryItem $lockedDest */
            $lockedDest = $locked->get($dest->id);

            $sourceBefore = (float) $lockedSource->quantity_on_hand;
            if ($sourceBefore < $quantity) {
                throw new DomainException(
                    "Insufficient stock of {$ingredient->name} at {$fromCounter->name} ({$sourceBefore} available)."
                );
            }

            $unitCostCents = (int) round((float) $lockedSource->average_unit_cost);
            $sourceWasLow = $lockedSource->is_low_stock;
            $sourceAfter = round($sourceBefore - $quantity, 3);

            $destBefore = (float) $lockedDest->quantity_on_hand;
            $destAfter = round($destBefore + $quantity, 3);
            $destAvgCost = $destBefore > 0 && $destAfter > 0
                ? (int) round((($destBefore * (float) $lockedDest->average_unit_cost) + ($quantity * $unitCostCents)) / $destAfter)
                : $unitCostCents;

            $transferCode = $this->inventory->nextSequentialCode(StockTransfer::class, 'transfer_code', 'TRF', 4);

            $transfer = StockTransfer::create([
                'transfer_code' => $transferCode,
                'ownership_type' => $fromCounter->ownership_type ?? CounterOwnershipType::UniversityOwned,
                'vendor_id' => $fromCounter->isVendorOperated() ? $fromCounter->vendor_id : null,
                'from_counter_id' => $fromCounter->id,
                'to_counter_id' => $toCounter->id,
                'ingredient_id' => $ingredient->id,
                'quantity' => number_format($quantity, 3, '.', ''),
                'unit_cost' => $unitCostCents,
                'status' => StockTransferStatus::Completed,
                'reason' => $trimmedReason,
                'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
                'initiated_by' => $actor->id,
                'completed_at' => now(),
            ]);

            $lockedSource->update([
                'quantity_on_hand' => number_format($sourceAfter, 3, '.', ''),
            ]);
            $lockedSource->refresh();
            if (! $sourceWasLow && $lockedSource->is_low_stock) {
                $lowStockTriggered = $lockedSource;
            }

            $lockedDest->update([
                'quantity_on_hand' => number_format($destAfter, 3, '.', ''),
                'average_unit_cost' => $destAvgCost,
                'last_received_at' => now(),
            ]);

            $this->inventory->createMovement(
                item: $lockedSource,
                type: StockMovementType::TransferOut,
                quantityDelta: -$quantity,
                quantityBefore: $sourceBefore,
                quantityAfter: $sourceAfter,
                unitCostCents: $unitCostCents,
                reason: "Transfer {$transferCode} to {$toCounter->name}: {$trimmedReason}",
                actor: $actor,
                stockTransferId: $transfer->id,
                reference: $transferCode,
                notes: $notes,
            );

            $this->inventory->createMovement(
                item: $lockedDest,
                type: StockMovementType::TransferIn,
                quantityDelta: $quantity,
                quantityBefore: $destBefore,
                quantityAfter: $destAfter,
                unitCostCents: $unitCostCents,
                reason: "Transfer {$transferCode} from {$fromCounter->name}: {$trimmedReason}",
                actor: $actor,
                stockTransferId: $transfer->id,
                reference: $transferCode,
                notes: $notes,
            );

            return $transfer->fresh(['fromCounter', 'toCounter', 'ingredient', 'movements']) ?? $transfer;
        });

        if ($lowStockTriggered instanceof InventoryItem) {
            $this->notifications->notifyIngredientLowStock($lowStockTriggered);
        }

        return $transfer;
    }
}
