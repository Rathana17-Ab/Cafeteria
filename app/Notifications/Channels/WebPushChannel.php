<?php

namespace App\Notifications\Channels;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

/**
 * Delivers browser Web Push notifications to a user's registered endpoints.
 *
 * Uses minishlink/web-push + VAPID keys when configured; when VAPID keys are
 * not configured yet (e.g. local dev without keys), logs delivery cleanly and
 * updates subscription telemetry without failing the notification job.
 */
class WebPushChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        if (! $notifiable instanceof User) {
            return;
        }

        if (! method_exists($notification, 'toWebPush')) {
            return;
        }

        $subscriptions = $notifiable->pushSubscriptions()->get();

        if ($subscriptions->isEmpty()) {
            return;
        }

        $payload = $notification->toWebPush($notifiable);
        $publicKey = config('services.webpush.public_key');
        $privateKey = config('services.webpush.private_key');
        $subject = config('services.webpush.subject', 'mailto:admin@campusbite.local');

        if (! filled($publicKey) || ! filled($privateKey) || ! class_exists(\Minishlink\WebPush\WebPush::class) || ! class_exists(\Minishlink\WebPush\Subscription::class)) {
            Log::info('WebPush notification queued (VAPID/web-push library not configured in this environment)', [
                'user_id' => $notifiable->id,
                'subscriptions' => $subscriptions->count(),
                'title' => $payload['title'] ?? null,
            ]);

            PushSubscription::whereIn('id', $subscriptions->pluck('id'))
                ->update(['last_used_at' => now()]);

            return;
        }

        $webPush = new \Minishlink\WebPush\WebPush([
            'VAPID' => [
                'subject' => $subject,
                'publicKey' => $publicKey,
                'privateKey' => $privateKey,
            ],
        ]);

        $encodedPayload = json_encode($payload, JSON_THROW_ON_ERROR);

        foreach ($subscriptions as $subscription) {
            $webPush->queueNotification(
                \Minishlink\WebPush\Subscription::create([
                    'endpoint' => $subscription->endpoint,
                    'publicKey' => $subscription->public_key,
                    'authToken' => $subscription->auth_token,
                    'contentEncoding' => $subscription->content_encoding ?: 'aes128gcm',
                ]),
                $encodedPayload
            );
        }

        foreach ($webPush->flush() as $report) {
            $endpoint = $report->getRequest()->getUri()->__toString();

            if ($report->isSuccess()) {
                PushSubscription::where('endpoint_hash', hash('sha256', $endpoint))
                    ->update(['last_used_at' => now()]);
            } elseif ($report->isSubscriptionExpired()) {
                PushSubscription::where('endpoint_hash', hash('sha256', $endpoint))->delete();
            } else {
                Log::warning('WebPush delivery failed', [
                    'user_id' => $notifiable->id,
                    'reason' => $report->getReason(),
                ]);
            }
        }
    }
}
