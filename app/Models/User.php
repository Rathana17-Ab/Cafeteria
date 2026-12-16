<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UniversityRole;
use App\Enums\VendorUserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Wallet|null $wallet
 * @property-read Collection|Order[] $orders
 * @property-read Collection|Counter[] $counters
 */
#[Fillable([
    'name',
    'email',
    'password',
    'phone',
    'student_id',
    'department',
    'bio',
    'avatar_path',
    'preferred_service_mode',
    'preferred_pickup_slot',
    'dietary_preference',
    'notify_order_ready',
    'notify_promos',
])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /** @var array<string, string> */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        // Without this the flag arrives as 1/0 rather than a boolean, so a
        // strict `=== true` check silently fails while a truthy one passes.
        'is_admin' => 'boolean',
        'university_role' => UniversityRole::class,
        'bite_points' => 'integer',
        'notify_order_ready' => 'boolean',
        'notify_promos' => 'boolean',
    ];

    public function avatarUrl(): ?string
    {
        if ($this->avatar_path) {
            return Storage::disk('public')->url($this->avatar_path);
        }

        if (! empty($this->avatar)) {
            return str_starts_with($this->avatar, 'http')
                ? $this->avatar
                : Storage::disk('public')->url($this->avatar);
        }

        return null;
    }

    public function campusId(): string
    {
        return $this->student_id ?: 'USEA-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }

    /** @return HasOne<Wallet, $this> */
    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->latest();
    }

    /** @return BelongsToMany<MenuItem, $this> */
    public function favoriteMenuItems(): BelongsToMany
    {
        return $this->belongsToMany(MenuItem::class, 'favorite_menu_items')->withTimestamps();
    }

    /** @return HasMany<MenuItemReview, $this> */
    public function menuItemReviews(): HasMany
    {
        return $this->hasMany(MenuItemReview::class);
    }

    /** @return HasMany<SecurityEvent, $this> */
    public function securityEvents(): HasMany
    {
        return $this->hasMany(SecurityEvent::class)->latest('created_at');
    }

    /** @return HasOne<NotificationPreference, $this> */
    public function notificationPreference(): HasOne
    {
        return $this->hasOne(NotificationPreference::class);
    }

    /** @return HasMany<PushSubscription, $this> */
    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    public function effectiveNotificationPreference(): NotificationPreference
    {
        return $this->relationLoaded('notificationPreference') && $this->notificationPreference
            ? $this->notificationPreference
            : NotificationPreference::forUser($this);
    }

    /** @return BelongsToMany<Counter, $this> */
    public function counters(): BelongsToMany
    {
        return $this->belongsToMany(Counter::class, 'counter_users')
            ->withPivot('role')
            ->withTimestamps();
    }

    /** @return BelongsToMany<Counter, $this> */
    public function adminCounters(): BelongsToMany
    {
        return $this->belongsToMany(Counter::class, 'counter_users')
            ->wherePivot('role', 'admin')
            ->withTimestamps();
    }

    /** @return BelongsToMany<Counter, $this> */
    public function staffCounters(): BelongsToMany
    {
        return $this->belongsToMany(Counter::class, 'counter_users')
            ->wherePivot('role', 'staff')
            ->withTimestamps();
    }

    public function isCounterAdmin(Counter $counter): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($counter->isVendorOperated()) {
            if ($counter->vendor_id === null) {
                return false;
            }

            $membership = VendorUser::query()
                ->where('vendor_id', $counter->vendor_id)
                ->where('user_id', $this->id)
                ->where('is_active', true)
                ->first();

            if ($membership === null) {
                return false;
            }

            if ($membership->role === VendorUserRole::Owner) {
                return true;
            }

            if ($membership->role === VendorUserRole::Staff) {
                return false;
            }

            return $this->adminCounters()->where('counters.id', $counter->id)->exists();
        }

        if ($this->activeVendors()->exists()) {
            return false;
        }

        if ($this->isUniversityManager()) {
            return true;
        }

        return $this->adminCounters()->where('counters.id', $counter->id)->exists();
    }

    public function isCounterStaff(Counter $counter): bool
    {
        return $this->staffCounters()->where('counters.id', $counter->id)->exists();
    }

    public function hasCounterAccess(Counter $counter): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($counter->isVendorOperated()) {
            if ($counter->vendor_id === null) {
                return false;
            }

            $membership = VendorUser::query()
                ->where('vendor_id', $counter->vendor_id)
                ->where('user_id', $this->id)
                ->where('is_active', true)
                ->first();

            if ($membership === null) {
                return false;
            }

            if ($membership->role === VendorUserRole::Owner) {
                return true;
            }

            return $this->counters()->where('counters.id', $counter->id)->exists();
        }

        if ($this->activeVendors()->exists()) {
            return false;
        }

        if ($this->isUniversityManager()) {
            return true;
        }

        return $this->counters()->where('counters.id', $counter->id)->exists();
    }

    /** @return BelongsToMany<Vendor, $this, VendorUser> */
    public function vendors(): BelongsToMany
    {
        return $this->belongsToMany(Vendor::class, 'vendor_users')
            ->using(VendorUser::class)
            ->withPivot(['role', 'is_active', 'assigned_by'])
            ->withTimestamps();
    }

    /** @return BelongsToMany<Vendor, $this, VendorUser> */
    public function activeVendors(): BelongsToMany
    {
        return $this->vendors()->wherePivot('is_active', true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->is_admin === true;
    }

    public function isUniversityManager(): bool
    {
        return $this->university_role === UniversityRole::UniversityManager;
    }

    public function isUniversityStaff(): bool
    {
        return $this->university_role === UniversityRole::UniversityStaff;
    }

    public function canAccessAdminConsole(): bool
    {
        return $this->isSuperAdmin() || $this->isUniversityManager();
    }

    public function vendorRole(Vendor $vendor): ?VendorUserRole
    {
        $record = $this->activeVendors()->where('vendors.id', $vendor->id)->first();

        return $record?->pivot?->role;
    }

    public function isVendorOwner(Vendor $vendor): bool
    {
        return $this->vendorRole($vendor) === VendorUserRole::Owner;
    }

    public function isVendorManager(Vendor $vendor): bool
    {
        return $this->vendorRole($vendor) === VendorUserRole::Manager;
    }

    public function hasVendorAccess(Vendor $vendor): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->activeVendors()->where('vendors.id', $vendor->id)->exists();
    }
}
