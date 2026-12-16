<?php

namespace App\Enums;

enum PurchaseRequestStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Converted = 'converted';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Submitted => 'Pending Approval',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::Converted => 'Converted to PO',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'status-badge status-tone-neutral',
            self::Submitted => 'status-badge status-tone-amber status-badge--live',
            self::Approved => 'status-badge status-tone-emerald',
            self::Converted => 'status-badge status-tone-indigo',
            self::Rejected, self::Cancelled => 'status-badge status-tone-rose',
        };
    }
}
