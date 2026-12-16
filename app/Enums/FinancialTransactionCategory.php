<?php

namespace App\Enums;

enum FinancialTransactionCategory: string
{
    case OrderCollection = 'order_collection';
    case OrderRefund = 'order_refund';
    case OperatingExpense = 'operating_expense';
    case SupplierPayment = 'supplier_payment';
    case CommissionFee = 'commission_fee';
    case RentFee = 'rent_fee';
    case SettlementPayout = 'settlement_payout';
    case SettlementCollection = 'settlement_collection';

    public function label(): string
    {
        return match ($this) {
            self::OrderCollection => 'Order Collection',
            self::OrderRefund => 'Order Refund',
            self::OperatingExpense => 'Operating Expense',
            self::SupplierPayment => 'Supplier Payment',
            self::CommissionFee => 'Commission Charge',
            self::RentFee => 'Fixed Rent Charge',
            self::SettlementPayout => 'Vendor Settlement Payout',
            self::SettlementCollection => 'Vendor Settlement Collection',
        };
    }
}
