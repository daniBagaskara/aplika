<?php

namespace App\Models;

use App\Enums\SchoolStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class School extends Model
{
    use HasFactory;

    private ?AcademicTerm $cachedActiveTerm = null;
    private bool $activeTermLoaded = false;

    protected $fillable = [
        'name',
        'npsn_or_code',
        'address',
        'phone',
        'email',
        'logo_path',
        'parent_institution',
        'logo_secondary_path',
        'letterhead_title',
        'letterhead_subtitle',
        'accreditation',
        'nss',
        'letter_number_format',
        'signatory_name',
        'signatory_title',
        'signatory_nip',
        'signature_path',
        'stamp_path',
        'website',
        'city',
        'ppdb_open',
        'ppdb_token',
        'ppdb_wave_label',
        'bank_name',
        'bank_account_number',
        'bank_account_holder',
        'payment_instructions',
        'active_academic_year',
        'require_paid_for_exam_card',
        'attendance_student_in',
        'attendance_student_out',
        'attendance_teacher_in',
        'attendance_teacher_out',
        'attendance_qr_ttl_seconds',
        'student_school_days',
        'teacher_school_days',
        'attendance_device_lock',
        'attendance_geofence_enabled',
        'attendance_latitude',
        'attendance_longitude',
        'attendance_radius_meters',
        'plan_id',
        'status',
        'trial_ends_at',
        'subscription_ends_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => SchoolStatus::class,
            'ppdb_open' => 'boolean',
            'require_paid_for_exam_card' => 'boolean',
            'attendance_qr_ttl_seconds' => 'integer',
            'student_school_days' => 'array',
            'teacher_school_days' => 'array',
            'attendance_device_lock' => 'boolean',
            'attendance_geofence_enabled' => 'boolean',
            'attendance_latitude' => 'float',
            'attendance_longitude' => 'float',
            'attendance_radius_meters' => 'integer',
            'trial_ends_at' => 'datetime',
            'subscription_ends_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (School $school): void {
            if (empty($school->ppdb_token)) {
                $school->ppdb_token = static::generatePpdbToken((string) $school->name);
            }
        });
    }

    public static function generatePpdbToken(string $schoolName = ''): string
    {
        $slug = Str::slug(Str::limit($schoolName, 20, '')) ?: 'sekolah';
        do {
            $token = $slug.'-'.Str::lower(Str::random(12));
        } while (static::query()->where('ppdb_token', $token)->exists());

        return $token;
    }

    public function ensurePpdbToken(): string
    {
        if (empty($this->ppdb_token)) {
            $this->ppdb_token = static::generatePpdbToken((string) $this->name);
            $this->saveQuietly();
        }

        return $this->ppdb_token;
    }

    public function regeneratePpdbToken(): string
    {
        $this->ppdb_token = static::generatePpdbToken((string) $this->name);
        $this->save();

        return $this->ppdb_token;
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function academicClasses(): HasMany
    {
        return $this->hasMany(AcademicClass::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function activeStudents(): HasMany
    {
        return $this->hasMany(Student::class)->where('status', 'active');
    }

    public function teachers(): HasMany
    {
        return $this->hasMany(Teacher::class);
    }

    public function ppdbApplicants(): HasMany
    {
        return $this->hasMany(PpdbApplicant::class);
    }

    public function letters(): HasMany
    {
        return $this->hasMany(Letter::class);
    }

    public function feeTypes(): HasMany
    {
        return $this->hasMany(FeeType::class);
    }

    public function studentBills(): HasMany
    {
        return $this->hasMany(StudentBill::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function holidays(): HasMany
    {
        return $this->hasMany(SchoolHoliday::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    /**
     * @return array<int, int>
     */
    public function effectiveSchoolDays(string $targetType = Attendance::TARGET_STUDENT): array
    {
        $raw = $targetType === Attendance::TARGET_TEACHER
            ? $this->teacher_school_days
            : $this->student_school_days;

        if (! is_array($raw) || $raw === []) {
            return [1, 2, 3, 4, 5];
        }

        $days = array_values(array_unique(array_filter(
            array_map('intval', $raw),
            fn (int $d) => $d >= 1 && $d <= 7
        )));

        return $days !== [] ? $days : [1, 2, 3, 4, 5];
    }

    public function attendanceInCutoff(string $targetType = Attendance::TARGET_STUDENT): string
    {
        $val = $targetType === Attendance::TARGET_TEACHER
            ? ($this->attendance_teacher_in ?: '07:00:00')
            : ($this->attendance_student_in ?: '07:15:00');

        return substr((string) $val, 0, 5);
    }

    public function attendanceOutTime(string $targetType = Attendance::TARGET_STUDENT): string
    {
        $val = $targetType === Attendance::TARGET_TEACHER
            ? ($this->attendance_teacher_out ?: '15:00:00')
            : ($this->attendance_student_out ?: '14:00:00');

        return substr((string) $val, 0, 5);
    }

    public function attendanceQrTtl(): int
    {
        $ttl = (int) ($this->attendance_qr_ttl_seconds ?: 30);

        return max(15, min(300, $ttl));
    }

    public function hasGeofenceConfigured(): bool
    {
        return (bool) $this->attendance_geofence_enabled
            && $this->attendance_latitude !== null
            && $this->attendance_longitude !== null;
    }

    public function attendanceRadiusMeters(): int
    {
        $r = (int) ($this->attendance_radius_meters ?: 150);

        return max(30, min(5000, $r));
    }

    /**
     * Computes Haversine distance in meters between the school's GPS coordinates and a given point.
     */
    public function distanceMetersFrom(float $lat, float $lng): float
    {
        $earthRadius = 6371000.0;
        $dLat = deg2rad($lat - (float) $this->attendance_latitude);
        $dLng = deg2rad($lng - (float) $this->attendance_longitude);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad((float) $this->attendance_latitude)) * cos(deg2rad($lat)) * (sin($dLng / 2) ** 2);

        return 2 * $earthRadius * asin(min(1.0, sqrt($a)));
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }

    public function units(): HasMany
    {
        return $this->hasMany(SchoolUnit::class);
    }

    public function letterTemplates(): HasMany
    {
        return $this->hasMany(LetterTemplate::class);
    }

    public function ppdbWaves(): HasMany
    {
        return $this->hasMany(PpdbWave::class);
    }

    public function assetLogs(): HasMany
    {
        return $this->hasMany(AssetLog::class);
    }

    public function academicTerms(): HasMany
    {
        return $this->hasMany(AcademicTerm::class);
    }

    public function classCategories(): HasMany
    {
        return $this->hasMany(ClassCategory::class);
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class);
    }

    public function classSchedules(): HasMany
    {
        return $this->hasMany(ClassSchedule::class);
    }

    public function examEvents(): HasMany
    {
        return $this->hasMany(ExamEvent::class);
    }

    public function reportTemplates(): HasMany
    {
        return $this->hasMany(ReportTemplate::class);
    }

    public function reportCards(): HasMany
    {
        return $this->hasMany(ReportCard::class);
    }

    public function opportunities(): HasMany
    {
        return $this->hasMany(Opportunity::class);
    }

    public function activeTerm(): ?AcademicTerm
    {
        if (! $this->activeTermLoaded) {
            $this->cachedActiveTerm = $this->academicTerms()->where('is_active', true)->first()
                ?? $this->academicTerms()->latest('id')->first();
            $this->activeTermLoaded = true;
        }

        return $this->cachedActiveTerm;
    }

    public function logoUrl(): ?string
    {
        if (empty($this->logo_path) || ! Storage::disk('public')->exists($this->logo_path)) {
            return null;
        }

        return route('school.logo', $this);
    }

    public function secondaryLogoUrl(): ?string
    {
        if (empty($this->logo_secondary_path) || ! Storage::disk('public')->exists($this->logo_secondary_path)) {
            return null;
        }

        return route('school.media', [$this, 'logo_secondary']);
    }

    public function mediaDiskFor(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        if (Storage::disk('local')->exists($path)) {
            return 'local';
        }

        if (Storage::disk('public')->exists($path)) {
            return 'public';
        }

        return null;
    }

    public function signatureUrl(): ?string
    {
        if ($this->mediaDiskFor($this->signature_path) === null) {
            return null;
        }

        return route('school.media', [$this, 'signature']);
    }

    public function stampUrl(): ?string
    {
        if ($this->mediaDiskFor($this->stamp_path) === null) {
            return null;
        }

        return route('school.media', [$this, 'stamp']);
    }

    public function mediaBase64DataUri(?string $path): ?string
    {
        $disk = $this->mediaDiskFor($path);
        if ($disk === null) {
            return null;
        }

        $bytes = Storage::disk($disk)->get($path);
        $mime = Storage::disk($disk)->mimeType($path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode($bytes);
    }

    public function logoBase64DataUri(): ?string
    {
        return $this->mediaBase64DataUri($this->logo_path);
    }

    public function secondaryLogoBase64DataUri(): ?string
    {
        return $this->mediaBase64DataUri($this->logo_secondary_path);
    }

    public function signatureBase64DataUri(): ?string
    {
        return $this->mediaBase64DataUri($this->signature_path);
    }

    public function stampBase64DataUri(): ?string
    {
        return $this->mediaBase64DataUri($this->stamp_path);
    }

    public function resolvedCity(): string
    {
        if (! empty($this->city)) {
            return trim($this->city);
        }

        return \App\Support\IndonesianFormat::cityFromAddress($this->address, '');
    }

    public function hasBankAccount(): bool
    {
        return trim((string) $this->bank_name) !== '' && trim((string) $this->bank_account_number) !== '';
    }

    public function hasFeature(string $featureKey): bool
    {
        $this->loadMissing('plan');

        return $this->plan?->hasFeature($featureKey) ?? false;
    }

    public function effectiveExpiresAt(): ?CarbonInterface
    {
        if ($this->status === SchoolStatus::Trial) {
            return $this->trial_ends_at;
        }

        return $this->subscription_ends_at ?? $this->trial_ends_at;
    }

    public function isOperationalAccessAllowed(): bool
    {
        return match ($this->status) {
            SchoolStatus::Suspended, SchoolStatus::Expired => false,
            SchoolStatus::Trial => $this->trial_ends_at === null || ! $this->trial_ends_at->isPast(),
            SchoolStatus::Active => $this->subscription_ends_at === null || ! $this->subscription_ends_at->isPast(),
        };
    }

    public function lockReason(): ?string
    {
        if ($this->isOperationalAccessAllowed()) {
            return null;
        }

        return match ($this->status) {
            SchoolStatus::Suspended => 'Akun sekolah saat ini sedang ditangguhkan. Silakan hubungi dukungan Aplika untuk informasi pemulihan akses.',
            SchoolStatus::Expired => 'Masa aktif langganan sekolah telah berakhir. Seluruh data sekolah tetap tersimpan aman dan akan pulih segera setelah perpanjangan.',
            SchoolStatus::Trial => 'Masa uji coba sekolah telah berakhir. Silakan lakukan aktivasi paket berlangganan untuk melanjutkan operasional.',
            SchoolStatus::Active => 'Masa berlaku langganan sekolah telah melewati tanggal jatuh tempo. Silakan lakukan perpanjangan langganan.',
        };
    }

    public function remainingDays(): ?int
    {
        $expiresAt = $this->effectiveExpiresAt();

        if ($expiresAt === null) {
            return null;
        }

        if ($expiresAt->isPast()) {
            return 0;
        }

        return (int) ceil(now()->diffInHours($expiresAt) / 24);
    }
}
