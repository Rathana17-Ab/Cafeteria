<?php

namespace App\Notifications\Concerns;

use App\Models\User;
use App\Notifications\Channels\WebPushChannel;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Support\Facades\Log;
use Throwable;

trait RespectsNotificationPreferences
{
    public int $tries = 3;

    /**
     * Exponential backoff intervals (in seconds) for queued notification retries.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60, 180];
    }

    public function viaQueue(): string
    {
        return 'notifications';
    }

    /**
     * Deliver in-app database notifications synchronously so the header bell
     * updates immediately even when no queue worker daemon is running, while
     * keeping email and web-push channels on the notifications queue.
     *
     * @return array<string, string>
     */
    public function viaConnections(): array
    {
        return [
            'database' => 'sync',
        ];
    }

    /**
     * Resolve enabled delivery channels for a notifiable user while respecting
     * category preferences and separating transactional/security alerts from
     * optional marketing toggles.
     *
     * @return list<string>
     */
    protected function resolveChannels(
        object $notifiable,
        string $category,
        bool $transactional = false,
        bool $includeMail = true,
    ): array {
        if (! $notifiable instanceof User) {
            return $includeMail ? ['database', 'mail'] : ['database'];
        }

        $pref = $notifiable->effectiveNotificationPreference();

        if (! $transactional && ! $pref->allowsCategory($category)) {
            return [];
        }

        $channels = [];

        if ($transactional || $pref->in_app_enabled) {
            $channels[] = 'database';

            if (in_array(config('broadcasting.default'), ['reverb', 'pusher'], true)) {
                $channels[] = 'broadcast';
            }
        }

        if ($includeMail && ($transactional || $pref->email_enabled)) {
            $channels[] = 'mail';
        }

        if ($pref->browser_push_enabled && $notifiable->pushSubscriptions()->exists()) {
            $channels[] = WebPushChannel::class;
        }

        return $channels;
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        $data = method_exists($this, 'toArray') ? $this->toArray($notifiable) : [];

        return new BroadcastMessage(array_merge($data, [
            'unread_count' => $notifiable instanceof User ? $notifiable->unreadNotifications()->count() : 0,
            'created_at_human' => 'Just now',
        ]));
    }

    /**
     * Default Web Push payload mapped from toArray() so every notification
     * supports browser push cleanly without duplicating fields.
     *
     * @return array<string, mixed>
     */
    public function toWebPush(object $notifiable): array
    {
        $data = method_exists($this, 'toArray') ? $this->toArray($notifiable) : [];

        return [
            'title' => (string) ($data['title'] ?? config('app.name', 'Campus Dining')),
            'body' => (string) ($data['message'] ?? 'You have a new Campus Dining update.'),
            'url' => (string) ($data['url'] ?? url('/notifications')),
            'category' => (string) ($data['category'] ?? 'general'),
            'icon' => url('/favicon.svg'),
        ];
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Queued notification failed permanently', [
            'notification' => static::class,
            'error' => $exception->getMessage(),
        ]);
    }
}
