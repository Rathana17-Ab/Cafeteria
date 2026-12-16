<?php

namespace App\Enums;

/**
 * Operating status of an independent cafeteria vendor.
 */
enum VendorStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Suspended => 'Suspended',
            self::Inactive => 'Inactive',
        };
    }

    public function isActive(): bool
    {
        return $this === self::Active;
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Active => 'status-badge status-tone-emerald',
            self::Suspended => 'status-badge status-tone-amber status-badge--live',
            self::Inactive => 'status-badge status-tone-neutral',
        };
    }
}
