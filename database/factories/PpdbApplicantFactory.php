<?php

namespace Database\Factories;

use App\Models\PpdbApplicant;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PpdbApplicant>
 */
class PpdbApplicantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'registration_code' => 'PPDB-'.now()->format('Y').'-'.fake()->unique()->numerify('####'),
            'full_name' => fake()->name(),
            'birth_date' => fake()->date('Y-m-d', '-6 years'),
            'gender' => fake()->randomElement(['L', 'P']),
            'parent_name' => fake()->name(),
            'parent_phone' => fake()->phoneNumber(),
            'address' => fake()->address(),
            'wave_or_track' => 'Gelombang Umum',
            'document_status' => PpdbApplicant::DOCUMENT_PENDING,
            'payment_status' => PpdbApplicant::PAYMENT_UNPAID,
            'admission_status' => PpdbApplicant::ADMISSION_PENDING,
            'converted_student_id' => null,
            'notes' => null,
        ];
    }
}
