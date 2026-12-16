<?php

namespace App\Enums;

enum ExpenseAllocationMethod: string
{
    case Direct = 'direct';
    case EqualSplit = 'equal_split';
    case SalesProRata = 'sales_pro_rata';

    public function label(): string
    {
        return match ($this) {
            self::Direct => 'Direct Counter Expense',
            self::EqualSplit => 'Equal Split Across Counters',
            self::SalesProRata => 'Sales Pro-Rata Allocation',
        };
    }
}
