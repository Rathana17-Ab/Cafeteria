<?php

namespace App\Notifications;

use App\Models\Order;
use App\Notifications\Concerns\GreetsRecipient;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderReadyNotification extends Notification implements ShouldQueue
{
    use GreetsRecipient, Queueable, RespectsNotificationPreferences;

    public function __construct(
        public readonly Order $order,
        public readonly ?string $counterName = null,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return $this->resolveChannels($notifiable, 'order', transactional: false);
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'category' => 'order',
            'title' => 'Ready for Pickup',
            'order_id' => $this->order->id,
            'reference_no' => $this->order->reference_no,
            'counter' => $this->counterName,
            'message' => "Order {$this->order->reference_no} is ready"
                .($this->counterName ? " at {$this->counterName}" : ''),
            'url' => route('orders.show', $this->order),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Order {$this->order->reference_no} is ready")
            ->greeting($this->readyFor($notifiable))
            ->line(
                $this->counterName
                    ? "Collect it from {$this->counterName}."
                    : 'Your order is ready to collect.'
            )
            ->line('Show your order reference at the counter.')
            ->action('View order', route('orders.show', $this->order));
    }
}
