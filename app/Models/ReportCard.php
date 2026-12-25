<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportCard extends Model
{
    use BelongsToSchool, HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';

    protected $fillable = [
        'school_id',
        'academic_term_id',
        'class_id',
        'student_id',
        'report_template_id',
        'status',
        'homeroom_note',
        'extracurricular_json',
        'attendance_snapshot_json',
        'average_score',
        'class_rank',
        'published_at',
        'published_by',
    ];

    protected function casts(): array
    {
        return [
            'extracurricular_json' => 'array',
            'attendance_snapshot_json' => 'array',
            'average_score' => 'decimal:2',
            'class_rank' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class, 'academic_term_id');
    }

    public function academicClass(): BelongsTo
    {
        return $this->belongsTo(AcademicClass::class, 'class_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(ReportTemplate::class, 'report_template_id');
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }
}
