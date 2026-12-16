<?php

namespace App\Models;

use App\Enums\CounterOwnershipType;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ExpenseCategory extends Model
{
    protected $fillable = [
        'ownership_type',
        'vendor_id',
        'code',
        'name',
        'is_direct_cogs_overhead',
        'is_active',
        'description',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'ownership_type' => CounterOwnershipType::class,
        'is_direct_cogs_overhead' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $category): void {
            $category->ownership_type ??= CounterOwnershipType::UniversityOwned;
        });

        static::saving(function (self $category): void {
            $ownership = $category->ownership_type ?? CounterOwnershipType::UniversityOwned;
            $category->ownership_type = $ownership;

            if ($ownership === CounterOwnershipType::UniversityOwned) {
                $category->vendor_id = null;
            } elseif ($category->vendor_id === null) {
                throw new DomainException('A vendor expense category must belong to a vendor.');
            }

            $category->code = Str::upper(trim((string) $category->code));
            if ($category->code === '') {
                throw new DomainException('Expense category code is required.');
            }

            $duplicateExists = self::query()
                ->where('ownership_type', $ownership->value)
                ->when(
                    $category->vendor_id !== null,
                    fn (Builder $q) => $q->where('vendor_id', $category->vendor_id),
                    fn (Builder $q) => $q->whereNull('vendor_id'),
                )
                ->where('code', $category->code)
                ->when($category->exists, fn (Builder $q) => $q->whereKeyNot($category->id))
                ->exists();

            if ($duplicateExists) {
                throw new DomainException("Expense category code '{$category->code}' already exists for this owner.");
            }
        });
    }

    public function isUniversityOwned(): bool
    {
        return $this->ownership_type === CounterOwnershipType::UniversityOwned;
    }

    public function isVendorOwned(): bool
    {
        return $this->ownership_type === CounterOwnershipType::VendorOperated;
    }

    public function matchesOwner(CounterOwnershipType $ownership, ?int $vendorId): bool
    {
        if ($this->ownership_type !== $ownership) {
            return false;
        }

        return $ownership === CounterOwnershipType::UniversityOwned
            ? $this->vendor_id === null && $vendorId === null
            : $this->vendor_id !== null && $this->vendor_id === $vendorId;
    }

    public function matchesCounterOwnership(Counter $counter): bool
    {
        return $this->matchesOwner(
            $counter->ownership_type ?? CounterOwnershipType::UniversityOwned,
            $counter->isVendorOperated() ? $counter->vendor_id : null,
        );
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForOwner(Builder $query, CounterOwnershipType $ownership, ?int $vendorId = null): Builder
    {
        return $query
            ->where('ownership_type', $ownership->value)
            ->when(
                $ownership === CounterOwnershipType::VendorOperated && $vendorId !== null,
                fn (Builder $q) => $q->where('vendor_id', $vendorId),
                fn (Builder $q) => $q->whereNull('vendor_id'),
            );
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** @return BelongsTo<Vendor, $this> */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /** @return HasMany<Expense, $this> */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }
}
