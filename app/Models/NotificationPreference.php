<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationPreference extends Model
{
    protected $fillable = [
        'user_id',
        'in_app_enabled',
        'browser_push_enabled',
        'email_enabled',
        'order_updates_enabled',
        'promotions_enabled',
        'rewards_enabled',
    ];

    protected function casts(): array
    {
        return [
            'in_app_enabled' => 'boolean',
            'browser_push_enabled' => 'boolean',
            'email_enabled' => 'boolean',
            'order_updates_enabled' => 'boolean',
            'promotions_enabled' => 'boolean',
            'rewards_enabled' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Resolve or initialize default preferences for a user.
     */
    public static function forUser(User $user): self
    {
        return static::firstOrCreate(
            ['user_id' => $user->id],
            [
                'in_app_enabled' => true,
                'browser_push_enabled' => false,
                'email_enabled' => true,
                'order_updates_enabled' => (bool) ($user->notify_order_ready ?? true),
                'promotions_enabled' => (bool) ($user->notify_promos ?? true),
                'rewards_enabled' => true,
            ]
        );
    }

    /**
     * Determine whether a notification category is enabled for this user.
     * Transactional and security notifications bypass optional marketing toggles.
     */
    public function allowsCategory(string $category): bool
    {
        return match ($category) {
            'security', 'transactional', 'system', 'payment' => true,
            'order' => $this->order_updates_enabled,
            'promotion', 'announcement' => $this->promotions_enabled,
            'reward' => $this->rewards_enabled,
            default => true,
        };
    }
}
