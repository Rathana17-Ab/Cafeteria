<?php

namespace App\Notifications;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Notifications\Concerns\GreetsRecipient;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderStatusNotification extends Notification implements ShouldQueue
{
    use GreetsRecipient, Queueable, RespectsNotificationPreferences;

    public function __construct(
        public readonly Order $order,
        public readonly OrderStatus $status,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return $this->resolveChannels(
            $notifiable,
            'order',
            transactional: $this->status === OrderStatus::Cancelled,
            includeMail: in_array($this->status, [OrderStatus::Cancelled, OrderStatus::Completed], true),
        );
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $counterName = $this->order->counter?->name ?? 'the counter';

        [$title, $message] = match ($this->status) {
            OrderStatus::Preparing => [
                'Order Accepted & Preparing',
                "Order {$this->order->reference_no} is now being prepared at {$counterName}.",
            ],
            OrderStatus::Completed => [
                'Order Completed',
                "Order {$this->order->reference_no} has been picked up. Enjoy your meal!",
            ],
            OrderStatus::Cancelled => [
                'Order Cancelled',
                "Order {$this->order->reference_no} was cancelled.",
            ],
            default => [
                'Order Status Updated',
                "Order {$this->order->reference_no} is now {$this->status->label()}.",
            ],
        };

        return [
            'category' => 'order',
            'title' => $title,
            'order_id' => $this->order->id,
            'reference_no' => $this->order->reference_no,
            'status' => $this->status->value,
            'message' => $message,
            'url' => route('orders.show', $this->order),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = $this->toArray($notifiable);

        return (new MailMessage)
            ->subject("{$data['title']} — {$this->order->reference_no}")
            ->greeting($this->greetingFor($notifiable))
            ->line($data['message'])
            ->action('View Order', route('orders.show', $this->order));
    }
}
