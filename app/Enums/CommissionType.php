<?php

namespace App\Enums;

/**
 * Sales commission structure applied to vendor-operated counter sales.
 */
enum CommissionType: string
{
    case None = 'none';
    case Percentage = 'percentage';
    case FixedPerOrder = 'fixed_per_order';
    case Hybrid = 'hybrid';

    public function label(): string
    {
        return match ($this) {
            self::None => 'No Commission',
            self::Percentage => 'Percentage of Sales',
            self::FixedPerOrder => 'Fixed Fee Per Order',
            self::Hybrid => 'Hybrid (% + Fixed Per Order)',
        };
    }

    public function usesPercentage(): bool
    {
        return in_array($this, [self::Percentage, self::Hybrid], true);
    }

    public function usesFixedPerOrder(): bool
    {
        return in_array($this, [self::FixedPerOrder, self::Hybrid], true);
    }
}
