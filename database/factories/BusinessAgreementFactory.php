<?php

namespace Database\Factories;

use App\Enums\AgreementStatus;
use App\Enums\CommissionType;
use App\Enums\RentCycle;
use App\Models\BusinessAgreement;
use App\Models\Counter;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BusinessAgreement>
 */
class BusinessAgreementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'counter_id' => fn () => Counter::create([
                'name' => fake()->unique()->company().' Stall',
                'slug' => fake()->unique()->slug(2),
                'status' => 'active',
            ])->id,
            'vendor_id' => Vendor::factory(),
            'title' => 'Standard Concession Agreement',
            'effective_from' => now()->startOfMonth()->toDateString(),
            'effective_to' => now()->addYear()->endOfMonth()->toDateString(),
            'fixed_rent_amount' => 30000,
            'rent_cycle' => RentCycle::Monthly,
            'commission_type' => CommissionType::Percentage,
            'commission_rate_bps' => 1000,
            'commission_fixed_amount' => 0,
            'status' => AgreementStatus::Draft,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (): array => [
            'status' => AgreementStatus::Active,
            'approved_at' => now(),
        ]);
    }
}
