<?php

namespace App\Enums;

enum FinancialDirection: string
{
    case Inflow = 'inflow';
    case Outflow = 'outflow';

    public function label(): string
    {
        return match ($this) {
            self::Inflow => 'Inflow',
            self::Outflow => 'Outflow',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Inflow => 'status-badge status-tone-emerald',
            self::Outflow => 'status-badge status-tone-rose',
        };
    }
}
