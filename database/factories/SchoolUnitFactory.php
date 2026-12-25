<?php

namespace Database\Factories;

use App\Models\School;
use App\Models\SchoolUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolUnit>
 */
class SchoolUnitFactory extends Factory
{
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'code' => 'UNIT-'.fake()->unique()->numerify('###'),
            'name' => 'Unit '.fake()->randomElement(['TK', 'SD', 'SMP']),
            'level' => fake()->randomElement(['TK', 'SD', 'SMP']),
            'head_name' => fake()->name(),
            'address' => fake()->address(),
            'is_active' => true,
        ];
    }
}
