<?php

namespace Database\Factories;

use App\Models\LetterTemplate;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LetterTemplate>
 */
class LetterTemplateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'code' => 'TPL-'.fake()->unique()->numerify('###'),
            'name' => 'Surat Keterangan '.fake()->word(),
            'default_subject' => 'Surat Keterangan Resmi',
            'body_template' => 'Yang bertanda tangan di bawah ini {signatory_title} {school_name} menerangkan bahwa {student_name} (NIS: {student_nis}) terdaftar di kelas {student_class}.',
            'is_active' => true,
        ];
    }
}
