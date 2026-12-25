<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicTerm extends Model
{
    use BelongsToSchool, HasFactory;

    public const SEMESTER_ODD = 'ganjil';
    public const SEMESTER_EVEN = 'genap';

    protected $fillable = [
        'school_id',
        'academic_year',
        'semester',
        'label',
        'start_date',
        'end_date',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(ClassSchedule::class, 'academic_term_id');
    }

    public function grades(): HasMany
    {
        return $this->hasMany(StudentGrade::class, 'academic_term_id');
    }

    public function reportCards(): HasMany
    {
        return $this->hasMany(ReportCard::class, 'academic_term_id');
    }

    public function examEvents(): HasMany
    {
        return $this->hasMany(ExamEvent::class, 'academic_term_id');
    }

    public function semesterLabel(): string
    {
        return $this->semester === self::SEMESTER_EVEN ? 'Genap' : 'Ganjil';
    }
}
