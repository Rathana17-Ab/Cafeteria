<?php

namespace App\Notifications;

use App\Models\Order;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class CounterPaymentReceivedNotification extends Notification implements ShouldQueue
{
    use Queueable, RespectsNotificationPreferences;

    public function __construct(
        public readonly Order $order,
        public readonly string $methodLabel,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return $this->resolveChannels($notifiable, 'payment', transactional: true, includeMail: false);
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $url = $this->order->counter_id
            ? route('counter.orders.show', [$this->order->counter_id, $this->order->id])
            : route('admin.orders.show', $this->order);

        return [
            'category' => 'payment',
            'title' => 'Payment Received',
            'order_id' => $this->order->id,
            'counter_id' => $this->order->counter_id,
            'amount' => $this->order->formatted_total,
            'message' => "Received {$this->order->formatted_total} via {$this->methodLabel} for order {$this->order->reference_no}.",
            'url' => $url,
        ];
    }
}
