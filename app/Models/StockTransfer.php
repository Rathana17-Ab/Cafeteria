<?php

namespace App\Models;

use App\Concerns\FormatsMoney;
use App\Enums\CounterOwnershipType;
use App\Enums\StockTransferStatus;
use DomainException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockTransfer extends Model
{
    use FormatsMoney;

    protected $fillable = [
        'transfer_code',
        'ownership_type',
        'vendor_id',
        'from_counter_id',
        'to_counter_id',
        'ingredient_id',
        'quantity',
        'unit_cost',
        'status',
        'reason',
        'notes',
        'initiated_by',
        'completed_at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'ownership_type' => CounterOwnershipType::class,
        'status' => StockTransferStatus::class,
        'quantity' => 'decimal:3',
        'unit_cost' => 'decimal:2',
        'completed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $transfer): void {
            $transfer->status ??= StockTransferStatus::Completed;
        });

        static::saving(function (self $transfer): void {
            if ($transfer->from_counter_id === $transfer->to_counter_id) {
                throw new DomainException('Source and destination counters must be different for a stock transfer.');
            }

            if ((float) $transfer->quantity <= 0) {
                throw new DomainException('Transfer quantity must be greater than zero.');
            }

            $fromCounter = $transfer->relationLoaded('fromCounter')
                ? $transfer->fromCounter
                : Counter::find($transfer->from_counter_id);
            $toCounter = $transfer->relationLoaded('toCounter')
                ? $transfer->toCounter
                : Counter::find($transfer->to_counter_id);
            $ingredient = $transfer->relationLoaded('ingredient')
                ? $transfer->ingredient
                : Ingredient::find($transfer->ingredient_id);

            if ($fromCounter !== null && $toCounter !== null) {
                if (($fromCounter->ownership_type ?? CounterOwnershipType::UniversityOwned) !== ($toCounter->ownership_type ?? CounterOwnershipType::UniversityOwned)
                    || $fromCounter->vendor_id !== $toCounter->vendor_id) {
                    throw new DomainException('Stock transfers cannot cross university and vendor ownership boundaries.');
                }

                if ($ingredient !== null && ! $ingredient->matchesCounterOwnership($fromCounter)) {
                    throw new DomainException('Transferred ingredient does not belong to the counters\' ownership boundary.');
                }

                $transfer->ownership_type = $fromCounter->ownership_type ?? CounterOwnershipType::UniversityOwned;
                $transfer->vendor_id = $fromCounter->isVendorOperated() ? $fromCounter->vendor_id : null;
            }
        });
    }

    /** @return Attribute<string, string> */
    protected function formattedUnitCost(): Attribute
    {
        return $this->money('unit_cost');
    }

    /** @return BelongsTo<Counter, $this> */
    public function fromCounter(): BelongsTo
    {
        return $this->belongsTo(Counter::class, 'from_counter_id');
    }

    /** @return BelongsTo<Counter, $this> */
    public function toCounter(): BelongsTo
    {
        return $this->belongsTo(Counter::class, 'to_counter_id');
    }

    /** @return BelongsTo<Vendor, $this> */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /** @return BelongsTo<Ingredient, $this> */
    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }

    /** @return BelongsTo<User, $this> */
    public function initiator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by');
    }

    /** @return HasMany<StockMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
