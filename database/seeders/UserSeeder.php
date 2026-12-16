<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Staff and student accounts, each with a wallet.
 *
 * Extracted from DatabaseSeeder so tests and console seeding can build a
 * realistic user base without pulling in the order history.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $this->createUser(
            ['name' => 'Cafeteria Admin', 'email' => 'admin@university.edu'],
            ['is_admin' => true],
            50000,
        );

        $students = [
            ['name' => 'John Student', 'email' => 'john@university.edu'],
            ['name' => 'Jane Student', 'email' => 'jane@university.edu'],
            ['name' => 'Mike Faculty', 'email' => 'mike@university.edu'],
            ['name' => 'Sara Student', 'email' => 'sara@university.edu'],
            ['name' => 'Sophea Keo', 'email' => 'sophea@university.edu'],
            ['name' => 'Vibol Chan', 'email' => 'vibol@university.edu'],
            ['name' => 'Rathana Sok', 'email' => 'rathana@university.edu'],
        ];

        foreach ($students as $student) {
            $this->createUser($student, [], fake()->numberBetween(25000, 90000));
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $extra
     */
    private function createUser(array $attributes, array $extra, int $balanceCents): void
    {
        $user = User::firstOrCreate(
            ['email' => $attributes['email']],
            array_merge($attributes, $extra, [
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ])
        );

        // Balances are stored in cents, matching menu item prices.
        Wallet::firstOrCreate(
            ['user_id' => $user->id],
            ['balance' => $balanceCents]
        );
    }
}
