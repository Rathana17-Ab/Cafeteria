<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $published_at
 * @property Carbon|null $expires_at
 */
class Announcement extends Model
{
    public const AUDIENCE_ALL = 'all';

    public const AUDIENCE_CUSTOMERS = 'customers';

    public const AUDIENCE_STALL_OWNERS = 'stall_owners';

    public const AUDIENCE_ADMINS = 'admins';

    protected $fillable = [
        'title',
        'body',
        'category',
        'audience',
        'is_published',
        'published_at',
        'expires_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return array<string, string> */
    public static function categoryOptions(): array
    {
        return [
            'general' => 'Campus Notice',
            'promotion' => 'Promotion & Deals',
            'schedule' => 'Hours & Schedule',
            'maintenance' => 'System & Maintenance',
        ];
    }

    /** @return array<string, string> */
    public static function audienceOptions(): array
    {
        return [
            self::AUDIENCE_ALL => 'Everyone (Customers & Stall Owners)',
            self::AUDIENCE_CUSTOMERS => 'Customers / Students',
            self::AUDIENCE_STALL_OWNERS => 'Stall Owners & Counter Staff',
            self::AUDIENCE_ADMINS => 'Administrators Only',
        ];
    }

    /**
     * Scope currently live, non-expired published announcements.
     */
    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where('is_published', true)
            ->where(function (Builder $q): void {
                $q->whereNull('published_at')->orWhere('published_at', '<=', now());
            })
            ->where(function (Builder $q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForUser(Builder $query, User $user): Builder
    {
        $audiences = [self::AUDIENCE_ALL];

        if ($user->is_admin) {
            $audiences[] = self::AUDIENCE_ADMINS;
        }

        $isStallOperator = $user->counters()->exists() || $user->activeVendors()->exists();

        if ($isStallOperator) {
            $audiences[] = self::AUDIENCE_STALL_OWNERS;
        }

        if (! $user->is_admin && ! $isStallOperator) {
            $audiences[] = self::AUDIENCE_CUSTOMERS;
        }

        return $query->whereIn('audience', $audiences);
    }

    public function isActive(): bool
    {
        if (! $this->is_published) {
            return false;
        }

        if ($this->published_at && $this->published_at->isFuture()) {
            return false;
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }

        return true;
    }

    public function categoryLabel(): string
    {
        return self::categoryOptions()[$this->category] ?? 'Campus Notice';
    }

    public function audienceLabel(): string
    {
        return self::audienceOptions()[$this->audience] ?? 'Everyone';
    }
}
