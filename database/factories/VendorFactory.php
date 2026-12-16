<?php

namespace Database\Factories;

use App\Enums\VendorStatus;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Vendor>
 */
class VendorFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(100, 999),
            'legal_name' => $name.' Co., Ltd.',
            'registration_no' => 'REG-'.fake()->numerify('#####'),
            'contact_name' => fake()->name(),
            'contact_email' => fake()->unique()->companyEmail(),
            'contact_phone' => fake()->phoneNumber(),
            'address' => fake()->address(),
            'status' => VendorStatus::Active,
        ];
    }

    public function suspended(): static
    {
        return $this->state(fn (): array => [
            'status' => VendorStatus::Suspended,
        ]);
    }
}
