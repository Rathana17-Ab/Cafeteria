<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Notifications\PickupReminderNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SendPickupReminders extends Command
{
    protected $signature = 'orders:send-pickup-reminders';

    protected $description = 'Send pickup reminders to customers whose Ready orders have been waiting at the counter';

    public function handle(): int
    {
        $waiting = Order::query()
            ->with(['user', 'counter'])
            ->where('status', OrderStatus::Ready)
            ->where('updated_at', '<=', now()->subMinutes(10))
            ->get();

        $sent = 0;

        foreach ($waiting as $order) {
            if (! $order->user) {
                continue;
            }

            $key = "pickup-reminder:{$order->id}";
            if (! Cache::add($key, true, now()->addHours(2))) {
                continue;
            }

            $order->user->notify(new PickupReminderNotification($order));
            $sent++;
        }

        $this->info("Sent {$sent} pickup reminder(s).");

        return self::SUCCESS;
    }
}
