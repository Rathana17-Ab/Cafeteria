<?php

namespace App\Enums;

enum StockMovementType: string
{
    case Receiving = 'receiving';
    case SaleDeduction = 'sale_deduction';
    case SaleReversalRestock = 'sale_reversal_restock';
    case AdjustmentIn = 'adjustment_in';
    case AdjustmentOut = 'adjustment_out';
    case TransferOut = 'transfer_out';
    case TransferIn = 'transfer_in';
    case CountVariance = 'count_variance';
    case Wastage = 'wastage';
    case Expired = 'expired';
    case Damaged = 'damaged';

    public function label(): string
    {
        return match ($this) {
            self::Receiving => 'Stock Receiving',
            self::SaleDeduction => 'Order Deduction',
            self::SaleReversalRestock => 'Pending Cancel Restock',
            self::AdjustmentIn => 'Adjustment (+)',
            self::AdjustmentOut => 'Adjustment (-)',
            self::TransferOut => 'Transfer Out',
            self::TransferIn => 'Transfer In',
            self::CountVariance => 'Physical Count Variance',
            self::Wastage => 'Wastage',
            self::Expired => 'Expired Stock',
            self::Damaged => 'Damaged Stock',
        };
    }

    public function isInflow(): bool
    {
        return in_array($this, [
            self::Receiving,
            self::SaleReversalRestock,
            self::AdjustmentIn,
            self::TransferIn,
        ], true);
    }

    public function isLoss(): bool
    {
        return in_array($this, [
            self::Wastage,
            self::Expired,
            self::Damaged,
        ], true);
    }
}
