<?php

namespace App\Notifications;

use App\Models\Order;
use App\Notifications\Concerns\GreetsRecipient;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderPlacedNotification extends Notification implements ShouldQueue
{
    use GreetsRecipient, Queueable, RespectsNotificationPreferences;

    public function __construct(public readonly Order $order) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return $this->resolveChannels($notifiable, 'order', transactional: true);
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'category' => 'order',
            'title' => 'Order Confirmed',
            'order_id' => $this->order->id,
            'reference_no' => $this->order->reference_no,
            'total' => $this->order->formatted_total,
            'status' => $this->order->status->value,
            'message' => "Order {$this->order->reference_no} placed — {$this->order->formatted_total}",
            'url' => route('orders.show', $this->order),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Order {$this->order->reference_no} received")
            ->greeting($this->thanksTo($notifiable))
            ->line("We have your order for {$this->order->formatted_total}.")
            ->line('It is now with the counter. We will let you know when it is ready to collect.')
            ->action('View order', route('orders.show', $this->order));
    }
}
