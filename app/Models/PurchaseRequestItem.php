<?php

namespace App\Models;

use App\Concerns\FormatsMoney;
use DomainException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseRequestItem extends Model
{
    use FormatsMoney;

    protected $fillable = [
        'purchase_request_id',
        'ingredient_id',
        'quantity_requested',
        'estimated_unit_cost',
        'notes',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'quantity_requested' => 'decimal:3',
        'estimated_unit_cost' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $line): void {
            if ((float) $line->quantity_requested <= 0) {
                throw new DomainException('Requested ingredient quantity must be greater than zero.');
            }

            if ($line->estimated_unit_cost < 0) {
                throw new DomainException('Estimated unit cost cannot be negative.');
            }

            $request = $line->relationLoaded('purchaseRequest')
                ? $line->purchaseRequest
                : PurchaseRequest::with('counter')->find($line->purchase_request_id);
            $ingredient = $line->relationLoaded('ingredient')
                ? $line->ingredient
                : Ingredient::find($line->ingredient_id);

            if ($request?->counter !== null && $ingredient !== null && ! $ingredient->matchesCounterOwnership($request->counter)) {
                throw new DomainException('Purchase request ingredient must match the counter\'s owner.');
            }
        });
    }

    /** @return Attribute<string, string> */
    protected function formattedEstimatedUnitCost(): Attribute
    {
        return $this->money('estimated_unit_cost');
    }

    public function estimatedLineTotalCents(): int
    {
        return (int) round((float) $this->quantity_requested * $this->estimated_unit_cost);
    }

    /** @return BelongsTo<PurchaseRequest, $this> */
    public function purchaseRequest(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    /** @return BelongsTo<Ingredient, $this> */
    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }
}
