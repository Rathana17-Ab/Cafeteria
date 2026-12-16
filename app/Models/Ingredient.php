<?php

namespace App\Models;

use App\Concerns\FormatsMoney;
use App\Enums\CounterOwnershipType;
use App\Enums\MeasurementUnit;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Ingredient extends Model
{
    use FormatsMoney;

    protected $fillable = [
        'ownership_type',
        'vendor_id',
        'sku',
        'name',
        'category',
        'base_unit',
        'standard_unit_cost',
        'default_reorder_level',
        'is_active',
        'notes',
        'created_by',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'ownership_type' => CounterOwnershipType::class,
        'base_unit' => MeasurementUnit::class,
        'standard_unit_cost' => 'decimal:2',
        'default_reorder_level' => 'decimal:3',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $ingredient): void {
            $ingredient->ownership_type ??= CounterOwnershipType::UniversityOwned;
            $ingredient->base_unit ??= MeasurementUnit::Piece;
        });

        static::saving(function (self $ingredient): void {
            $ownership = $ingredient->ownership_type ?? CounterOwnershipType::UniversityOwned;
            $ingredient->ownership_type = $ownership;

            if ($ownership === CounterOwnershipType::UniversityOwned) {
                $ingredient->vendor_id = null;
            } elseif ($ingredient->vendor_id === null) {
                throw new DomainException('A vendor-owned ingredient must be assigned to a vendor.');
            }

            $ingredient->sku = Str::upper(trim((string) $ingredient->sku));
            if ($ingredient->sku === '') {
                throw new DomainException('Ingredient SKU is required.');
            }

            if ((float) $ingredient->standard_unit_cost < 0 || (float) $ingredient->default_reorder_level < 0) {
                throw new DomainException('Ingredient cost and reorder level cannot be negative.');
            }

            $duplicateExists = self::query()
                ->where('ownership_type', $ownership->value)
                ->when(
                    $ingredient->vendor_id !== null,
                    fn (Builder $q) => $q->where('vendor_id', $ingredient->vendor_id),
                    fn (Builder $q) => $q->whereNull('vendor_id'),
                )
                ->where('sku', $ingredient->sku)
                ->when($ingredient->exists, fn (Builder $q) => $q->whereKeyNot($ingredient->id))
                ->exists();

            if ($duplicateExists) {
                throw new DomainException("Ingredient SKU '{$ingredient->sku}' already exists for this owner.");
            }
        });
    }

    /** @return Attribute<string, string> */
    protected function formattedStandardCost(): Attribute
    {
        return $this->money('standard_unit_cost');
    }

    public function isUniversityOwned(): bool
    {
        return $this->ownership_type === CounterOwnershipType::UniversityOwned;
    }

    public function isVendorOwned(): bool
    {
        return $this->ownership_type === CounterOwnershipType::VendorOperated;
    }

    public function matchesCounterOwnership(Counter $counter): bool
    {
        $counterOwnership = $counter->ownership_type ?? CounterOwnershipType::UniversityOwned;
        if ($this->ownership_type !== $counterOwnership) {
            return false;
        }

        return $counterOwnership === CounterOwnershipType::UniversityOwned
            ? $this->vendor_id === null && $counter->vendor_id === null
            : $this->vendor_id !== null && $this->vendor_id === $counter->vendor_id;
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

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<InventoryItem, $this> */
    public function inventoryItems(): HasMany
    {
        return $this->hasMany(InventoryItem::class);
    }

    /** @return HasMany<RecipeIngredient, $this> */
    public function recipeIngredients(): HasMany
    {
        return $this->hasMany(RecipeIngredient::class);
    }

    /** @return HasMany<StockMovement, $this> */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /** @return HasMany<PurchaseRequestItem, $this> */
    public function purchaseRequestItems(): HasMany
    {
        return $this->hasMany(PurchaseRequestItem::class);
    }

    /** @return HasMany<PurchaseOrderItem, $this> */
    public function purchaseOrderItems(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    /** @return HasMany<GoodsReceiptItem, $this> */
    public function goodsReceiptItems(): HasMany
    {
        return $this->hasMany(GoodsReceiptItem::class);
    }
}
