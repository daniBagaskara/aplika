<?php

namespace Database\Factories;

use App\Models\PpdbWave;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PpdbWave>
 */
class PpdbWaveFactory extends Factory
{
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'name' => 'Gelombang '.fake()->unique()->numberBetween(1, 99),
            'track' => fake()->randomElement(['Reguler', 'Prestasi', 'Beasiswa']),
            'quota' => 50,
            'start_date' => now()->subDays(10)->toDateString(),
            'end_date' => now()->addDays(20)->toDateString(),
            'is_active' => true,
        ];
    }
}
