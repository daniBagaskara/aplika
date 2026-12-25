<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use BelongsToSchool, HasFactory;

    public const TARGET_STUDENT = 'student';
    public const TARGET_TEACHER = 'teacher';

    public const STATUS_PRESENT = 'present';
    public const STATUS_SICK = 'sick';
    public const STATUS_PERMISSION = 'permission';
    public const STATUS_ABSENT = 'absent';
    public const STATUS_LATE = 'late';
    public const STATUS_DUTY = 'duty';

    public const METHOD_MANUAL = 'manual';
    public const METHOD_QR_CAMERA = 'qr_camera';
    public const METHOD_QR_SCANNER = 'qr_scanner';
    public const METHOD_LEAVE_REQUEST = 'leave_request';

    protected $fillable = [
        'school_id',
        'academic_term_id',
        'attendance_date',
        'target_type',
        'student_id',
        'teacher_id',
        'class_id',
        'status',
        'check_in_at',
        'check_out_at',
        'check_in_method',
        'check_out_method',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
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

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(bool $includeDuty = false): array
    {
        $options = [
            self::STATUS_PRESENT => 'Hadir',
            self::STATUS_LATE => 'Terlambat',
            self::STATUS_SICK => 'Sakit',
            self::STATUS_PERMISSION => 'Izin',
            self::STATUS_ABSENT => 'Alpa',
        ];

        if ($includeDuty) {
            $options[self::STATUS_DUTY] = 'Dinas';
        }

        return $options;
    }

    public function statusLabel(): string
    {
        return self::statusOptions(true)[$this->status] ?? ucfirst($this->status);
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_PRESENT, self::STATUS_DUTY => 'status-active',
            self::STATUS_LATE, self::STATUS_SICK, self::STATUS_PERMISSION => 'status-warning',
            default => 'status-danger',
        };
    }

    public function methodLabel(?string $method = null): string
    {
        return match ($method ?? $this->check_in_method) {
            self::METHOD_QR_CAMERA => 'QR Kamera',
            self::METHOD_QR_SCANNER => 'QR Scanner',
            self::METHOD_LEAVE_REQUEST => 'Izin Disetujui',
            default => 'Manual',
        };
    }
}
