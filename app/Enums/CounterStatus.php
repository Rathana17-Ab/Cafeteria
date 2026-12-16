<?php

namespace App\Enums;

/**
 * Whether a counter is serving, and if not, why.
 */
enum CounterStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Maintenance = 'maintenance';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Inactive => 'Inactive',
            self::Maintenance => 'Maintenance',
        };
    }

    public function acceptsOrders(): bool
    {
        return $this === self::Active;
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Active => 'status-badge status-tone-emerald',
            self::Maintenance => 'status-badge status-tone-amber status-badge--live',
            self::Inactive => 'status-badge status-tone-neutral',
        };
    }
}
