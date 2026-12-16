<?php

namespace App\Support;

use App\Models\MenuItem;

class StudentDishVisual
{
    /**
     * Resolve pastel tile tone index (0..2) and icon keyword for dishes without photos.
     *
     * @return array{toneClass: string, icon: string}
     */
    public static function forItem(MenuItem $item, int $index = 0): array
    {
        $name = strtolower($item->name.' '.($item->category?->name ?? ''));

        $icon = match (true) {
            str_contains($name, 'coffee') || str_contains($name, 'tea') || str_contains($name, 'latte') => 'cup',
            str_contains($name, 'water') || str_contains($name, 'soda') || str_contains($name, 'cola') => 'bottle',
            str_contains($name, 'juice') || str_contains($name, 'smoothie') || str_contains($name, 'beverage') || str_contains($name, 'drink') => 'juice',
            str_contains($name, 'soup') || str_contains($name, 'stew') || str_contains($name, 'noodle') || str_contains($name, 'rice') || str_contains($name, 'bowl') => 'bowl',
            str_contains($name, 'cake') || str_contains($name, 'pudding') || str_contains($name, 'dessert') || str_contains($name, 'roll') => 'dessert',
            default => 'plate',
        };

        $tone = abs((int) ($item->id ?? $index)) % 3;

        return [
            'toneClass' => "student-pastel-{$tone}",
            'icon' => $icon,
        ];
    }
}
