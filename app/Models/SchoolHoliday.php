<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolHoliday extends Model
{
    use BelongsToSchool, HasFactory;

    public const TYPE_NATIONAL_HOLIDAY = 'national_holiday';
    public const TYPE_SEMESTER_BREAK = 'semester_break';
    public const TYPE_SCHOOL_HOLIDAY = 'school_holiday';
    public const TYPE_EXAM_PERIOD = 'exam_period';
    public const TYPE_ACTIVITY = 'activity';

    public const SCOPE_ALL = 'all';
    public const SCOPE_STUDENT = 'student';
    public const SCOPE_TEACHER = 'teacher';

    protected $fillable = [
        'school_id',
        'academic_term_id',
        'title',
        'type',
        'target_scope',
        'is_day_off',
        'start_date',
        'end_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_day_off' => 'boolean',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class, 'academic_term_id');
    }

    /**
     * @return array<string, string>
     */
    public static function typeOptions(): array
    {
        return [
            self::TYPE_NATIONAL_HOLIDAY => 'Libur Nasional / Cuti Bersama',
            self::TYPE_SEMESTER_BREAK => 'Libur Semester / Akhir Tahun',
            self::TYPE_SCHOOL_HOLIDAY => 'Libur Khusus Sekolah / Yayasan',
            self::TYPE_EXAM_PERIOD => 'Masa Ujian (PTS / PAS / US)',
            self::TYPE_ACTIVITY => 'Kegiatan Sekolah / Rapat / IHT',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function scopeOptions(): array
    {
        return [
            self::SCOPE_ALL => 'Semua (Siswa & Guru)',
            self::SCOPE_STUDENT => 'Khusus Siswa (Guru Tetap Masuk)',
            self::SCOPE_TEACHER => 'Khusus Guru & Staf',
        ];
    }

    public function typeLabel(): string
    {
        return self::typeOptions()[$this->type] ?? ucfirst($this->type);
    }

    public function scopeLabel(): string
    {
        return self::scopeOptions()[$this->target_scope] ?? ucfirst($this->target_scope);
    }

    public function appliesTo(string $targetType): bool
    {
        return $this->target_scope === self::SCOPE_ALL || $this->target_scope === $targetType;
    }
}
