<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReportTemplate extends Model
{
    use BelongsToSchool, HasFactory;

    public const CURRICULUM_MERDEKA = 'merdeka';
    public const CURRICULUM_K13 = 'k13';
    public const CURRICULUM_CUSTOM = 'custom';

    protected $fillable = [
        'school_id',
        'code',
        'name',
        'curriculum',
        'paper_size',
        'layout_style',
        'show_school_logo',
        'show_ranking',
        'show_attendance',
        'show_extracurricular',
        'show_notes',
        'weight_assignment',
        'weight_midterm',
        'weight_final',
        'header_text',
        'footer_text',
        'grading_scale_json',
        'custom_sections_json',
        'is_default',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'show_school_logo' => 'boolean',
            'show_ranking' => 'boolean',
            'show_attendance' => 'boolean',
            'show_extracurricular' => 'boolean',
            'show_notes' => 'boolean',
            'weight_assignment' => 'integer',
            'weight_midterm' => 'integer',
            'weight_final' => 'integer',
            'grading_scale_json' => 'array',
            'custom_sections_json' => 'array',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function reportCards(): HasMany
    {
        return $this->hasMany(ReportCard::class);
    }

    /**
     * @return array<string, string>
     */
    public static function curriculumOptions(): array
    {
        return [
            self::CURRICULUM_MERDEKA => 'Kurikulum Merdeka',
            self::CURRICULUM_K13 => 'Kurikulum 2013 (K13)',
            self::CURRICULUM_CUSTOM => 'Kustom',
        ];
    }

    public function curriculumLabel(): string
    {
        return self::curriculumOptions()[$this->curriculum] ?? ucfirst($this->curriculum);
    }

    /**
     * @return array<int, array{grade:string, min:int, max:int, desc:string}>
     */
    public function gradingScale(): array
    {
        $scale = $this->grading_scale_json;
        if (is_array($scale) && count($scale) > 0) {
            return $scale;
        }

        return [
            ['grade' => 'A', 'min' => 90, 'max' => 100, 'desc' => 'Sangat Baik'],
            ['grade' => 'B', 'min' => 80, 'max' => 89, 'desc' => 'Baik'],
            ['grade' => 'C', 'min' => 70, 'max' => 79, 'desc' => 'Cukup'],
            ['grade' => 'D', 'min' => 0, 'max' => 69, 'desc' => 'Perlu Bimbingan'],
        ];
    }

    public function predicateFor(?float $score): ?string
    {
        if ($score === null) {
            return null;
        }

        foreach ($this->gradingScale() as $row) {
            $min = (float) ($row['min'] ?? 0);
            if ($score >= $min) {
                return (string) ($row['grade'] ?? 'C');
            }
        }

        return 'D';
    }
}
