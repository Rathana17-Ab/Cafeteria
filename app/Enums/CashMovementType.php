<?php

namespace App\Enums;

enum CashMovementType: string
{
    case Sale = 'sale';
    case Refund = 'refund';
    case PaidIn = 'paid_in';
    case PaidOut = 'paid_out';

    public function label(): string
    {
        return match ($this) {
            self::Sale => 'Cash Sale',
            self::Refund => 'Cash Refund',
            self::PaidIn => 'Paid-In (Float / Deposit)',
            self::PaidOut => 'Paid-Out (Petty Cash / Drop)',
        };
    }

    public function isInflow(): bool
    {
        return $this === self::Sale || $this === self::PaidIn;
    }

    public function sign(): int
    {
        return $this->isInflow() ? 1 : -1;
    }
}
