<?php

namespace App\Notifications;

use App\Models\Order;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class CounterNewOrderNotification extends Notification implements ShouldQueue
{
    use Queueable, RespectsNotificationPreferences;

    public function __construct(public readonly Order $order) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return $this->resolveChannels($notifiable, 'order', transactional: true, includeMail: false);
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $customer = $this->order->user?->name ?? 'Customer';
        $url = $this->order->counter_id
            ? route('counter.orders.show', [$this->order->counter_id, $this->order->id])
            : route('admin.orders.show', $this->order);

        return [
            'category' => 'order',
            'title' => 'New Incoming Order',
            'order_id' => $this->order->id,
            'counter_id' => $this->order->counter_id,
            'reference_no' => $this->order->reference_no,
            'amount' => $this->order->formatted_total,
            'message' => "New order {$this->order->reference_no} from {$customer} ({$this->order->formatted_total} · {$this->order->paymentStatusLabel()}).",
            'url' => $url,
        ];
    }
}
