<?php

namespace App\Enums;

enum SettlementDirection: string
{
    case ToVendor = 'to_vendor';
    case FromVendor = 'from_vendor';

    public function label(): string
    {
        return match ($this) {
            self::ToVendor => 'Payout to Vendor',
            self::FromVendor => 'Collection from Vendor',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::ToVendor => 'status-badge status-tone-indigo',
            self::FromVendor => 'status-badge status-tone-emerald',
        };
    }
}
