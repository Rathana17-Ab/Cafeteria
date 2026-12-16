<?php

namespace App\Enums;

/**
 * A user's organizational role within an independent vendor account.
 */
enum VendorUserRole: string
{
    case Owner = 'owner';
    case Manager = 'manager';
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Vendor Owner',
            self::Manager => 'Vendor Manager',
            self::Staff => 'Vendor Staff',
        };
    }

    public function canManageVendor(): bool
    {
        return $this === self::Owner;
    }

    public function canManageCounters(): bool
    {
        return in_array($this, [self::Owner, self::Manager], true);
    }
}
