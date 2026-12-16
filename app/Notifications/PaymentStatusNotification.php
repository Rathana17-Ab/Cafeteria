<?php

namespace App\Notifications;

use App\Models\Order;
use App\Notifications\Concerns\GreetsRecipient;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentStatusNotification extends Notification implements ShouldQueue
{
    use GreetsRecipient, Queueable, RespectsNotificationPreferences;

    public function __construct(
        public readonly Order $order,
        public readonly string $outcome, // confirmed | failed | expired
        public readonly string $methodLabel,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return $this->resolveChannels($notifiable, 'payment', transactional: true);
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        [$title, $message] = match ($this->outcome) {
            'confirmed' => [
                'Payment Confirmed',
                "Payment of {$this->order->formatted_total} via {$this->methodLabel} confirmed for {$this->order->reference_no}.",
            ],
            'expired' => [
                'Payment Expired',
                "Your {$this->methodLabel} bill for {$this->order->reference_no} expired before payment was completed.",
            ],
            default => [
                'Payment Failed',
                "Payment via {$this->methodLabel} could not be completed for {$this->order->reference_no}.",
            ],
        };

        return [
            'category' => 'payment',
            'title' => $title,
            'order_id' => $this->order->id,
            'reference_no' => $this->order->reference_no,
            'amount' => $this->order->formatted_total,
            'outcome' => $this->outcome,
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
            ->action('View Order Details', route('orders.show', $this->order));
    }
}
