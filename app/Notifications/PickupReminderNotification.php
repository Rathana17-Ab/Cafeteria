<?php

namespace App\Notifications;

use App\Models\Order;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class PickupReminderNotification extends Notification implements ShouldQueue
{
    use Queueable, RespectsNotificationPreferences;

    public function __construct(public readonly Order $order) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return $this->resolveChannels($notifiable, 'order', transactional: false, includeMail: false);
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $counter = $this->order->counter?->name ?? 'the cafeteria counter';

        return [
            'category' => 'order',
            'title' => 'Pickup Reminder',
            'order_id' => $this->order->id,
            'reference_no' => $this->order->reference_no,
            'message' => "Reminder: Order {$this->order->reference_no} is waiting for pickup at {$counter} ({$this->order->pickupSlotLabel()}).",
            'url' => route('orders.show', $this->order),
        ];
    }
}
