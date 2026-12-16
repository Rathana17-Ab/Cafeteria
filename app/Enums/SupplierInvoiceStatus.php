<?php

namespace App\Enums;

enum SupplierInvoiceStatus: string
{
    case Pending = 'pending';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';
    case Overdue = 'overdue';
    case Void = 'void';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Unpaid',
            self::PartiallyPaid => 'Partially Paid',
            self::Paid => 'Paid',
            self::Overdue => 'Overdue',
            self::Void => 'Void',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'status-badge status-tone-amber',
            self::PartiallyPaid => 'status-badge status-tone-indigo',
            self::Paid => 'status-badge status-tone-emerald',
            self::Overdue, self::Void => 'status-badge status-tone-rose',
        };
    }
}
