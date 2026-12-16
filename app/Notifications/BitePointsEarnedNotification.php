<?php

namespace App\Notifications;

use App\Models\Order;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class BitePointsEarnedNotification extends Notification implements ShouldQueue
{
    use Queueable, RespectsNotificationPreferences;

    public function __construct(
        public readonly Order $order,
        public readonly int $points,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return $this->resolveChannels($notifiable, 'reward', transactional: false, includeMail: false);
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'category' => 'reward',
            'title' => 'Bite Points Earned',
            'order_id' => $this->order->id,
            'points' => $this->points,
            'message' => "You earned +{$this->points} Bite Points from order {$this->order->reference_no}.",
            'url' => route('wallet.index'),
        ];
    }
}
