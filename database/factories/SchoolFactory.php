<?php

namespace Database\Factories;

use App\Enums\SchoolStatus;
use App\Models\Plan;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<School>
 */
class SchoolFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'SD Swasta '.fake()->company(),
            'npsn_or_code' => (string) fake()->unique()->numerify('20######'),
            'address' => fake()->address(),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->unique()->companyEmail(),
            'logo_path' => null,
            'active_academic_year' => '2026/2027',
            'plan_id' => Plan::factory(),
            'status' => SchoolStatus::Active,
            'trial_ends_at' => null,
            'subscription_ends_at' => now()->addMonth(),
        ];
    }

    public function trial(int $days = 14): static
    {
        return $this->state(fn () => [
            'status' => SchoolStatus::Trial,
            'trial_ends_at' => now()->addDays($days),
            'subscription_ends_at' => null,
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'status' => SchoolStatus::Expired,
            'subscription_ends_at' => now()->subDay(),
        ]);
    }

    public function suspended(): static
    {
        return $this->state(fn () => [
            'status' => SchoolStatus::Suspended,
        ]);
    }
}
