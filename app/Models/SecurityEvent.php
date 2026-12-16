<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class SecurityEvent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'event_type',
        'description',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(?User $user, string $eventType, string $description): void
    {
        if (! $user) {
            return;
        }

        try {
            if (! Schema::hasTable('security_events')) {
                return;
            }

            $userAgent = request()->userAgent();

            static::create([
                'user_id' => $user->id,
                'event_type' => $eventType,
                'description' => mb_substr($description, 0, 255),
                'ip_address' => request()->ip(),
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 512) : null,
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Never block auth or security mutations if logging fails.
        }
    }

    public function deviceLabel(): string
    {
        $ua = strtolower((string) $this->user_agent);

        if ($ua === '') {
            return __('Unknown device');
        }

        $browser = match (true) {
            str_contains($ua, 'edg') => 'Edge',
            str_contains($ua, 'chrome') && ! str_contains($ua, 'chromium') => 'Chrome',
            str_contains($ua, 'firefox') => 'Firefox',
            str_contains($ua, 'safari') && ! str_contains($ua, 'chrome') => 'Safari',
            default => 'Browser',
        };

        $os = match (true) {
            str_contains($ua, 'iphone') || str_contains($ua, 'ipad') => 'iOS',
            str_contains($ua, 'android') => 'Android',
            str_contains($ua, 'mac os') || str_contains($ua, 'macintosh') => 'macOS',
            str_contains($ua, 'windows') => 'Windows',
            str_contains($ua, 'linux') => 'Linux',
            default => 'Device',
        };

        return "{$browser} on {$os}";
    }

    public function badgeTone(): string
    {
        return match ($this->event_type) {
            'failed_login', 'two_factor_disabled', 'passkey_removed' => 'amber',
            'password_changed', 'password_reset', 'two_factor_enabled', 'passkey_added', 'sessions_revoked' => 'emerald',
            default => 'slate',
        };
    }

    public function label(): string
    {
        return match ($this->event_type) {
            'login' => __('Sign-in'),
            'failed_login' => __('Failed Sign-in'),
            'password_changed' => __('Password Changed'),
            'password_reset' => __('Password Reset'),
            'two_factor_enabled' => __('2FA Enabled'),
            'two_factor_disabled' => __('2FA Disabled'),
            'passkey_added' => __('Passkey Added'),
            'passkey_removed' => __('Passkey Removed'),
            'sessions_revoked' => __('Sessions Revoked'),
            default => __('Security Event'),
        };
    }
}
