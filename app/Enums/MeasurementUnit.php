<?php

namespace App\Enums;

enum MeasurementUnit: string
{
    case Gram = 'g';
    case Kilogram = 'kg';
    case Milliliter = 'ml';
    case Liter = 'l';
    case Piece = 'pcs';
    case Portion = 'portion';
    case Pack = 'pack';

    public function label(): string
    {
        return match ($this) {
            self::Gram => 'Grams (g)',
            self::Kilogram => 'Kilograms (kg)',
            self::Milliliter => 'Milliliters (ml)',
            self::Liter => 'Liters (l)',
            self::Piece => 'Pieces (pcs)',
            self::Portion => 'Portions',
            self::Pack => 'Packs',
        };
    }

    public function shortLabel(): string
    {
        return $this->value;
    }
}
