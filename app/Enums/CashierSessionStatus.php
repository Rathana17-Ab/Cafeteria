<?php

namespace App\Enums;

enum CashierSessionStatus: string
{
    case Open = 'open';
    case Closed = 'closed';
    case Flagged = 'flagged';
    case Approved = 'approved';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open Shift',
            self::Closed => 'Closed (Balanced)',
            self::Flagged => 'Closed (Discrepancy)',
            self::Approved => 'Manager Approved',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Open => 'status-badge status-tone-cyan status-badge--live',
            self::Closed => 'status-badge status-tone-indigo',
            self::Flagged => 'status-badge status-tone-amber status-badge--live',
            self::Approved => 'status-badge status-tone-emerald',
        };
    }
}
