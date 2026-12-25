<?php

namespace Database\Factories;

use App\Models\Plan;
use Database\Seeders\PlanSeeder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->slug(2),
            'name' => 'Paket '.ucfirst(fake()->word()),
            'description' => fake()->sentence(),
            'max_students' => null,
            'max_users' => null,
            'max_student_accounts' => 0,
            'features_json' => PlanSeeder::defaultFeaturesForTier(Plan::CODE_BASIC),
            'monthly_price' => 199000,
            'semester_price' => 1090000,
            'annual_price' => 1990000,
            'is_active' => true,
        ];
    }
}
