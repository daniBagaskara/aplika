<?php

namespace Database\Factories;

use App\Models\AcademicClass;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicClass>
 */
class AcademicClassFactory extends Factory
{
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'name' => 'Kelas '.fake()->numberBetween(1, 6).'A',
            'level' => (string) fake()->numberBetween(1, 6),
            'academic_year' => '2026/2027',
        ];
    }
}
