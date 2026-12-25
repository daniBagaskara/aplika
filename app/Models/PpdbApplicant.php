<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PpdbApplicant extends Model
{
    use BelongsToSchool, HasFactory;

    public const ADMISSION_PENDING = 'pending';
    public const ADMISSION_ACCEPTED = 'accepted';
    public const ADMISSION_REJECTED = 'rejected';

    public const DOCUMENT_PENDING = 'pending';
    public const DOCUMENT_VERIFIED = 'verified';
    public const DOCUMENT_REVISION = 'revision';

    public const PAYMENT_UNPAID = 'unpaid';
    public const PAYMENT_PAID = 'paid';

    protected $fillable = [
        'school_id',
        'registration_code',
        'full_name',
        'nisn',
        'nik',
        'birth_place',
        'birth_date',
        'gender',
        'religion',
        'origin_school',
        'father_name',
        'mother_name',
        'parent_name',
        'parent_phone',
        'parent_email',
        'parent_occupation',
        'address',
        'wave_or_track',
        'ppdb_wave_id',
        'document_status',
        'document_note',
        'payment_status',
        'admission_status',
        'converted_student_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
        ];
    }

    public function convertedStudent(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'converted_student_id');
    }

    public function wave(): BelongsTo
    {
        return $this->belongsTo(PpdbWave::class, 'ppdb_wave_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PpdbDocument::class, 'ppdb_applicant_id');
    }

    public function admissionLabel(): string
    {
        return match ($this->admission_status) {
            self::ADMISSION_ACCEPTED => 'Diterima',
            self::ADMISSION_REJECTED => 'Ditolak',
            default => 'Menunggu Seleksi',
        };
    }

    public function admissionBadgeClass(): string
    {
        return match ($this->admission_status) {
            self::ADMISSION_ACCEPTED => 'status-active',
            self::ADMISSION_REJECTED => 'status-danger',
            default => 'status-warning',
        };
    }

    public function documentLabel(): string
    {
        return match ($this->document_status) {
            self::DOCUMENT_VERIFIED => 'Terverifikasi',
            self::DOCUMENT_REVISION => 'Perlu Perbaikan',
            default => 'Belum Diperiksa',
        };
    }

    public function paymentLabel(): string
    {
        return $this->payment_status === self::PAYMENT_PAID ? 'Lunas' : 'Belum Bayar';
    }
}
