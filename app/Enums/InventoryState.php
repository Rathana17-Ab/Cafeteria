<?php

namespace App\Enums;

enum InventoryState: string
{
    case None = 'none';
    case Deducted = 'deducted';
    case Restocked = 'restocked';
    case WastageLogged = 'wastage_logged';

    public function label(): string
    {
        return match ($this) {
            self::None => 'No Recipe Deduction',
            self::Deducted => 'Ingredients Deducted',
            self::Restocked => 'Returned to Stock',
            self::WastageLogged => 'Prepared Food Wastage',
        };
    }
}
