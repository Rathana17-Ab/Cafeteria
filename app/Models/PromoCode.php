<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** @property Carbon|null $expires_at */
class PromoCode extends Model
{
    protected $fillable = [
        'code',
        'title',
        'description',
        'discount_type',
        'discount_value',
        'min_order_amount',
        'is_active',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'integer',
            'min_order_amount' => 'integer',
            'is_active' => 'boolean',
            'expires_at' => 'datetime',
        ];
    }

    public function isValidForAmount(int|float $subtotalCents): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return false;
        }

        return (int) round($subtotalCents) >= $this->min_order_amount;
    }

    /**
     * Calculate discount in minor units (cents).
     */
    public function calculateDiscount(int|float $subtotalCents): int
    {
        $subtotal = max(0, (int) round($subtotalCents));
        if (! $this->isValidForAmount($subtotal)) {
            return 0;
        }

        if ($this->discount_type === 'fixed') {
            return min($subtotal, $this->discount_value);
        }

        $percent = max(0, min(100, $this->discount_value));

        return min($subtotal, (int) round($subtotal * ($percent / 100)));
    }
}
