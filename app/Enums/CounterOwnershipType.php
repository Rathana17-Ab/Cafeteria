<?php

namespace App\Enums;

/**
 * Defines who legally operates a cafeteria counter and owns its sales.
 */
enum CounterOwnershipType: string
{
    case UniversityOwned = 'university_owned';
    case VendorOperated = 'vendor_operated';

    public function label(): string
    {
        return match ($this) {
            self::UniversityOwned => 'University Owned',
            self::VendorOperated => 'Vendor Operated',
        };
    }

    public function isUniversityOwned(): bool
    {
        return $this === self::UniversityOwned;
    }

    public function isVendorOperated(): bool
    {
        return $this === self::VendorOperated;
    }
}
