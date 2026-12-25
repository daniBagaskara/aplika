<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveRequest extends Model
{
    use BelongsToSchool, HasFactory;

    public const REQUESTER_STUDENT = 'student';
    public const REQUESTER_TEACHER = 'teacher';

    public const CATEGORY_SICK = 'sick';
    public const CATEGORY_PERMISSION = 'permission';
    public const CATEGORY_DUTY = 'duty';
    public const CATEGORY_LATE_ARRIVAL = 'late_arrival';
    public const CATEGORY_EARLY_LEAVE = 'early_leave';

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'school_id',
        'academic_term_id',
        'requester_type',
        'student_id',
        'teacher_id',
        'class_id',
        'submitted_by',
        'category',
        'start_date',
        'end_date',
        'planned_time',
        'reason',
        'attachment_path',
        'status',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class, 'academic_term_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function academicClass(): BelongsTo
    {
        return $this->belongsTo(AcademicClass::class, 'class_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return array<string, string>
     */
    public static function categoryOptions(string $requesterType = self::REQUESTER_STUDENT): array
    {
        if ($requesterType === self::REQUESTER_TEACHER) {
            return [
                self::CATEGORY_SICK => 'Sakit',
                self::CATEGORY_PERMISSION => 'Izin / Cuti Pribadi',
                self::CATEGORY_DUTY => 'Tugas Dinas Luar',
                self::CATEGORY_LATE_ARRIVAL => 'Izin Datang Terlambat',
                self::CATEGORY_EARLY_LEAVE => 'Izin Meninggalkan Pekerjaan',
            ];
        }

        return [
            self::CATEGORY_SICK => 'Sakit',
            self::CATEGORY_PERMISSION => 'Izin Tidak Masuk',
            self::CATEGORY_LATE_ARRIVAL => 'Izin Datang Terlambat',
            self::CATEGORY_EARLY_LEAVE => 'Izin Meninggalkan Kelas / Pulang Awal',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function allCategoryLabels(): array
    {
        return [
            self::CATEGORY_SICK => 'Sakit',
            self::CATEGORY_PERMISSION => 'Izin',
            self::CATEGORY_DUTY => 'Tugas Dinas Luar',
            self::CATEGORY_LATE_ARRIVAL => 'Datang Terlambat',
            self::CATEGORY_EARLY_LEAVE => 'Meninggalkan Kelas/Kerja',
        ];
    }

    public function categoryLabel(): string
    {
        return self::categoryOptions($this->requester_type)[$this->category]
            ?? self::allCategoryLabels()[$this->category]
            ?? ucfirst($this->category);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED => 'Disetujui',
            self::STATUS_REJECTED => 'Ditolak',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => 'Menunggu',
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED => 'status-active',
            self::STATUS_REJECTED => 'status-danger',
            self::STATUS_CANCELLED => 'status-neutral',
            default => 'status-warning',
        };
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function requesterName(): string
    {
        if ($this->requester_type === self::REQUESTER_TEACHER) {
            return $this->teacher?->full_name ?? '-';
        }

        return $this->student?->full_name ?? '-';
    }

    public function requesterMeta(): string
    {
        if ($this->requester_type === self::REQUESTER_TEACHER) {
            return $this->teacher?->position ?? 'Guru / Staf';
        }

        $nis = $this->student?->nis ?? '-';
        $class = $this->academicClass?->name ?? $this->student?->academicClass?->name ?? 'Tanpa rombel';

        return "{$nis} · {$class}";
    }
}
