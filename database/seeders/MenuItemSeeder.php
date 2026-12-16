<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\MenuItem;
use Illuminate\Database\Seeder;

class MenuItemSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            // Rice & Noodles
            ['category' => 'Rice & Noodles', 'name' => 'Fried Rice',         'description' => 'Classic fried rice with egg and vegetables.',    'price' => 5000],
            ['category' => 'Rice & Noodles', 'name' => 'Chicken Noodle Soup', 'description' => 'Clear broth noodles with tender chicken.',         'price' => 6000],
            ['category' => 'Rice & Noodles', 'name' => 'Pad Thai',           'description' => 'Stir-fried rice noodles with shrimp and peanuts.', 'price' => 7000],

            // Grilled & Fried
            ['category' => 'Grilled & Fried', 'name' => 'Grilled Chicken',   'description' => 'Marinated grilled chicken with steamed rice.',      'price' => 8000],
            ['category' => 'Grilled & Fried', 'name' => 'Fried Chicken',     'description' => 'Crispy Southern-style fried chicken.',              'price' => 7000],

            // Soups & Stews
            ['category' => 'Soups & Stews', 'name' => 'Tom Yum',            'description' => 'Spicy and sour Thai soup with shrimp.',             'price' => 6500],
            ['category' => 'Soups & Stews', 'name' => 'Green Curry',        'description' => 'Creamy green curry with coconut milk.',              'price' => 7500],

            // Snacks
            ['category' => 'Snacks', 'name' => 'Spring Rolls',              'description' => 'Crispy vegetable spring rolls.',                    'price' => 3000],
            ['category' => 'Snacks', 'name' => 'Mango Salad',              'description' => 'Shredded green mango with lime dressing.',           'price' => 3500],

            // Beverages
            ['category' => 'Beverages', 'name' => 'Iced Coffee',            'description' => 'Strong Thai-style iced coffee with condensed milk.', 'price' => 2500],
            ['category' => 'Beverages', 'name' => 'Fresh Orange Juice',     'description' => 'Freshly squeezed orange juice.',                    'price' => 3000],
            ['category' => 'Beverages', 'name' => 'Water',                  'description' => 'Mineral water 500ml.',                              'price' => 1000],

            // Desserts
            ['category' => 'Desserts', 'name' => 'Mango Sticky Rice',       'description' => 'Sweet sticky rice with fresh mango slices.',         'price' => 5000],
            ['category' => 'Desserts', 'name' => 'Coconut Pudding',         'description' => 'Soft coconut milk pudding with palm sugar.',         'price' => 3000],
        ];

        foreach ($items as $item) {
            $category = Category::where('name', $item['category'])->first();

            if ($category) {
                MenuItem::firstOrCreate(
                    ['name' => $item['name'], 'category_id' => $category->id],
                    [
                        'description' => $item['description'],
                        'price' => $item['price'],
                        'is_available' => true,
                    ]
                );
            }
        }
    }
}
