<?php

namespace Database\Factories;

use App\Models\School;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Teacher>
 */
class TeacherFactory extends Factory
{
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'nip_or_nuptk' => (string) fake()->numerify('198#########'),
            'full_name' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'position' => fake()->randomElement(['Guru Kelas', 'Guru Mapel', 'Wali Kelas', 'Staf TU']),
            'status' => 'active',
        ];
    }
}
