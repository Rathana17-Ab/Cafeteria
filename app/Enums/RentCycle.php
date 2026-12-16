<?php

namespace App\Enums;

/**
 * Billing interval for fixed counter rental fees under a vendor agreement.
 */
enum RentCycle: string
{
    case None = 'none';
    case Daily = 'daily';
    case Weekly = 'weekly';
    case Monthly = 'monthly';
    case Semester = 'semester';
    case Yearly = 'yearly';

    public function label(): string
    {
        return match ($this) {
            self::None => 'No Fixed Rent',
            self::Daily => 'Daily',
            self::Weekly => 'Weekly',
            self::Monthly => 'Monthly',
            self::Semester => 'Per Semester',
            self::Yearly => 'Yearly',
        };
    }
}
