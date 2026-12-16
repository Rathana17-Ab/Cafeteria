<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Rice & Noodles', 'image_url' => null],
            ['name' => 'Grilled & Fried', 'image_url' => null],
            ['name' => 'Soups & Stews',   'image_url' => null],
            ['name' => 'Snacks',           'image_url' => null],
            ['name' => 'Beverages',        'image_url' => null],
            ['name' => 'Desserts',         'image_url' => null],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(['name' => $category['name']], $category);
        }
    }
}
