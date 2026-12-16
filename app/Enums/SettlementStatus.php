<?php

namespace App\Enums;

enum SettlementStatus: string
{
    case Draft = 'draft';
    case Finalized = 'finalized';
    case PartiallySettled = 'partially_settled';
    case Settled = 'settled';
    case Void = 'void';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft Statement',
            self::Finalized => 'Finalized',
            self::PartiallySettled => 'Partially Settled',
            self::Settled => 'Settled',
            self::Void => 'Void',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'status-badge status-tone-neutral',
            self::Finalized => 'status-badge status-tone-amber',
            self::PartiallySettled => 'status-badge status-tone-indigo',
            self::Settled => 'status-badge status-tone-emerald',
            self::Void => 'status-badge status-tone-rose',
        };
    }
}
