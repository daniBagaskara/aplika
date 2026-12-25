<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamEvent extends Model
{
    use BelongsToSchool, HasFactory;

    protected $fillable = [
        'school_id',
        'academic_term_id',
        'title',
        'exam_type',
        'start_date',
        'end_date',
        'target_cohort_year',
        'target_level',
        'card_note',
        'is_published',
        'require_paid_bills',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_published' => 'boolean',
            'require_paid_bills' => 'boolean',
        ];
    }

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class, 'academic_term_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(ExamSchedule::class)->orderBy('exam_date')->orderBy('start_time');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(ExamSession::class)->orderBy('sort_order')->orderBy('start_time');
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(ExamRoom::class)->orderBy('sort_order')->orderBy('name');
    }

    public function proctorAssignments(): HasMany
    {
        return $this->hasMany(ExamProctorAssignment::class)->orderBy('exam_date')->orderBy('exam_session_id');
    }

    public function cards(): HasMany
    {
        return $this->hasMany(ExamCard::class);
    }

    /**
     * @return array<string, string>
     */
    public static function typeOptions(): array
    {
        return [
            'uts' => 'UTS / PTS',
            'uas' => 'UAS / PAS',
            'pat' => 'PAT / UKK',
            'us' => 'Ujian Sekolah',
            'custom' => 'Lainnya',
        ];
    }

    public function typeLabel(): string
    {
        return self::typeOptions()[$this->exam_type] ?? strtoupper($this->exam_type);
    }
}
