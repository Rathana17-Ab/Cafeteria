<?php

namespace App\Enums;

enum SupplierPaymentMethod: string
{
    case BankTransfer = 'bank_transfer';
    case Cash = 'cash';
    case Khqr = 'khqr';
    case Check = 'check';

    public function label(): string
    {
        return match ($this) {
            self::BankTransfer => 'Bank Transfer',
            self::Cash => 'Cash',
            self::Khqr => 'Bakong KHQR',
            self::Check => 'Check / Cheque',
        };
    }
}
