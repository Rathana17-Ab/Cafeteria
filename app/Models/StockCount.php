<?php

namespace App\Models;

use App\Enums\CounterOwnershipType;
use App\Enums\StockCountStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class StockCount extends Model
{
    protected $fillable = [
        'count_code',
        'counter_id',
        'ownership_type',
        'vendor_id',
        'status',
        'counted_by',
        'approved_by',
        'counted_at',
        'approved_at',
        'notes',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'ownership_type' => CounterOwnershipType::class,
        'status' => StockCountStatus::class,
        'counted_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $count): void {
            if ($count->getRawOriginal('status') === StockCountStatus::Approved->value) {
                throw new LogicException('Approved physical stock counts are locked and cannot be modified.');
            }
        });
    }

    public function isDraft(): bool
    {
        return $this->status === StockCountStatus::Draft;
    }

    public function isApproved(): bool
    {
        return $this->status === StockCountStatus::Approved;
    }

    /** @return BelongsTo<Counter, $this> */
    public function counter(): BelongsTo
    {
        return $this->belongsTo(Counter::class);
    }

    /** @return BelongsTo<Vendor, $this> */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /** @return BelongsTo<User, $this> */
    public function counterStaff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counted_by');
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** @return HasMany<StockCountItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(StockCountItem::class);
    }

    /** @return HasMany<StockMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
