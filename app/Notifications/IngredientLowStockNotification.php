<?php

namespace App\Notifications;

use App\Models\InventoryItem;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class IngredientLowStockNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly InventoryItem $inventoryItem,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $ingredient = $this->inventoryItem->ingredient;
        $counter = $this->inventoryItem->counter;
        $unit = $ingredient?->base_unit?->shortLabel() ?? 'units';
        $onHand = number_format((float) $this->inventoryItem->quantity_on_hand, 2);
        $reorder = number_format((float) $this->inventoryItem->reorder_level, 2);

        $ingredientName = $ingredient !== null ? $ingredient->name : 'Ingredient';
        $counterName = $counter !== null ? $counter->name : 'Counter';

        return [
            'type' => 'ingredient_low_stock',
            'title' => 'Ingredient Low Stock Alert',
            'message' => "{$ingredientName} at {$counterName} is at {$onHand} {$unit} (reorder level: {$reorder} {$unit}).",
            'counter_id' => $this->inventoryItem->counter_id,
            'ingredient_id' => $this->inventoryItem->ingredient_id,
            'inventory_item_id' => $this->inventoryItem->id,
            'url' => $counter ? route('counter.dashboard', $counter) : route('menu.index'),
        ];
    }
}
