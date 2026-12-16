<?php

namespace Database\Seeders;

use App\Models\Counter;
use App\Models\MenuItem;
use App\Models\User;
use Illuminate\Database\Seeder;

class CounterSeeder extends Seeder
{
    public function run(): void
    {
        $counters = [
            [
                'name' => 'Grill Station',
                'slug' => 'grill-station',
                'description' => 'Charcoal grill for burgers, skewers and grilled chicken.',
                'status' => 'active',
                'location' => 'Hall A, West Wing',
                'operating_hours' => ['open' => '11:00', 'close' => '15:00'],
            ],
            [
                'name' => 'Asian Kitchen',
                'slug' => 'asian-kitchen',
                'description' => 'Stir-fry, noodles and curries cooked to order.',
                'status' => 'active',
                'location' => 'Hall A, East Wing',
                'operating_hours' => ['open' => '11:00', 'close' => '14:30'],
            ],
            [
                'name' => 'Fresh Salad Bar',
                'slug' => 'fresh-salad-bar',
                'description' => 'Cold salads, wraps and healthy grab-and-go options.',
                'status' => 'active',
                'location' => 'Hall B, Atrium',
                'operating_hours' => ['open' => '10:30', 'close' => '15:00'],
            ],
            [
                'name' => 'Dessert & Coffee',
                'slug' => 'dessert-coffee',
                'description' => 'Espresso bar, fresh juice and Thai desserts.',
                'status' => 'maintenance',
                'location' => 'Hall B, Atrium',
                'operating_hours' => ['open' => '09:00', 'close' => '16:00'],
            ],
        ];

        foreach ($counters as $counter) {
            $model = Counter::firstOrCreate(
                ['slug' => $counter['slug']],
                $counter
            );

            // menu_items.counter_id is a plain FK, so assign directly.
            foreach (MenuItem::inRandomOrder()->limit(4)->pluck('id') as $menuItemId) {
                MenuItem::whereKey($menuItemId)->update(['counter_id' => $model->id]);
            }
        }

        // Give counter staff a couple of admins, mirroring a real deployment.
        $staff = User::where('is_admin', false)->take(3)->get();

        $grill = Counter::where('slug', 'grill-station')->first();
        $asian = Counter::where('slug', 'asian-kitchen')->first();

        if ($staff->isNotEmpty() && $grill) {
            $grill->users()->syncWithoutDetaching([
                $staff[0]->id => ['role' => 'admin'],
            ]);
        }

        if ($staff->count() > 1 && $asian) {
            $asian->users()->syncWithoutDetaching([
                $staff[1]->id => ['role' => 'staff'],
            ]);
        }
    }
}
