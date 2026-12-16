<?php

namespace App\Enums;

enum StockCountStatus: string
{
    case Draft = 'draft';
    case Completed = 'completed';
    case Approved = 'approved';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft Count',
            self::Completed => 'Completed',
            self::Approved => 'Approved & Posted',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'status-badge status-tone-indigo',
            self::Completed => 'status-badge status-tone-amber',
            self::Approved => 'status-badge status-tone-emerald',
        };
    }
}
