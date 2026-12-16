<?php

namespace App\Notifications;

use App\Models\MenuItem;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class MenuItemStockAlertNotification extends Notification implements ShouldQueue
{
    use Queueable, RespectsNotificationPreferences;

    public function __construct(
        public readonly MenuItem $menuItem,
        public readonly string $state = 'out_of_stock', // out_of_stock | low_stock
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return $this->resolveChannels($notifiable, 'system', transactional: true, includeMail: false);
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $title = $this->state === 'low_stock' ? 'Low Stock Warning' : 'Item Out of Stock';
        $message = $this->state === 'low_stock'
            ? "{$this->menuItem->name} is running low on stock."
            : "{$this->menuItem->name} is now marked out of stock.";

        $url = $this->menuItem->counter_id
            ? route('counter.menu-items.index', $this->menuItem->counter_id)
            : route('admin.menu-items.index');

        return [
            'category' => 'system',
            'title' => $title,
            'menu_item_id' => $this->menuItem->id,
            'state' => $this->state,
            'message' => $message,
            'url' => $url,
        ];
    }
}
