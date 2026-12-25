<?php

namespace Database\Factories;

use App\Models\Letter;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Letter>
 */
class LetterFactory extends Factory
{
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'letter_type' => Letter::TYPE_TEMPLATE_BASED,
            'letter_number' => fake()->unique()->numerify('###').'/SK/XII/'.now()->format('Y'),
            'letter_date' => now()->toDateString(),
            'subject' => 'Surat Keterangan Aktif Siswa',
            'recipient_or_sender' => fake()->name(),
            'student_id' => null,
            'body_or_file' => 'Menerangkan bahwa siswa yang bersangkutan benar terdaftar aktif.',
            'attachment_path' => null,
            'template_key' => 'active_student',
            'signatory_name' => 'Kepala Sekolah',
            'signatory_title' => 'Kepala Sekolah',
        ];
    }
}
