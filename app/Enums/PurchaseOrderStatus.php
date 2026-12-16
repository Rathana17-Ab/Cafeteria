<?php

namespace App\Enums;

enum PurchaseOrderStatus: string
{
    case Draft = 'draft';
    case Issued = 'issued';
    case InDelivery = 'in_delivery';
    case PartiallyReceived = 'partially_received';
    case Received = 'received';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft PO',
            self::Issued => 'Issued to Supplier',
            self::InDelivery => 'In Delivery',
            self::PartiallyReceived => 'Partially Received',
            self::Received => 'Fully Received',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'status-badge status-tone-neutral',
            self::Issued => 'status-badge status-tone-indigo',
            self::InDelivery, self::PartiallyReceived => 'status-badge status-tone-amber status-badge--live',
            self::Received => 'status-badge status-tone-emerald',
            self::Cancelled => 'status-badge status-tone-rose',
        };
    }

    public function canReceiveGoods(): bool
    {
        return in_array($this, [
            self::Issued,
            self::InDelivery,
            self::PartiallyReceived,
        ], true);
    }
}
