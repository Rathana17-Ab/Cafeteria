<?php

namespace App\Enums;

enum ExpenseStatus: string
{
    case Recorded = 'recorded';
    case Approved = 'approved';
    case Void = 'void';

    public function label(): string
    {
        return match ($this) {
            self::Recorded => 'Recorded',
            self::Approved => 'Approved',
            self::Void => 'Void',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Recorded => 'status-badge status-tone-indigo',
            self::Approved => 'status-badge status-tone-emerald',
            self::Void => 'status-badge status-tone-rose',
        };
    }
}
