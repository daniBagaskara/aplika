<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\School;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Carbon\CarbonInterface;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;

class AttendanceQrService
{
    private const PREFIX = 'APLIKA';
    private const VERSION = 'v2';
    public const DEVICE_COOKIE_NAME = 'aplika_device_token';

    public function __construct(
        private readonly AcademicCalendarService $calendarService
    ) {
    }

    /**
     * Validates optional Device Binding & Geo-Fencing guards before issuing a QR token.
     * Returns an optional Cookie to attach if a device was just bound for the first time.
     *
     * @return array{cookie:?Cookie, distance_meters:?int}
     */
    public function verifyIssuanceGuards(
        School $school,
        User $user,
        Request $request,
        ?float $lat = null,
        ?float $lng = null
    ): array {
        $cookieToAttach = null;
        $distanceMeters = null;

        // Check Layer 3 (Geo-Fencing GPS) BEFORE binding a new device token,
        // so a failed GPS check never writes a bound_device_token without sending the cookie!
        if ($school->hasGeofenceConfigured()) {
            if ($lat === null || $lng === null) {
                throw new DomainException(
                    'Lokasi GPS wajib diaktifkan untuk menampilkan QR Absensi. Izinkan akses lokasi di browser lalu muat ulang QR.'
                );
            }

            $distance = (int) round($school->distanceMetersFrom($lat, $lng));
            $radius = $school->attendanceRadiusMeters();
            $distanceMeters = $distance;

            if ($distance > $radius) {
                throw new DomainException(
                    "Anda berada di luar area sekolah ({$distance} m dari titik sekolah, batas maksimal {$radius} m). QR hanya dapat dibuat di lingkungan sekolah."
                );
            }
        }

        // Layer 2: Device Binding (optional per school)
        if ($school->attendance_device_lock) {
            $incomingToken = (string) ($request->cookie(self::DEVICE_COOKIE_NAME) ?? '');
            if ($user->bound_device_token === null) {
                $newToken = Str::random(40);
                $ua = mb_substr((string) $request->userAgent(), 0, 110);
                $user->update([
                    'bound_device_token' => hash('sha256', $newToken),
                    'bound_device_label' => $ua !== '' ? $ua : 'Perangkat terdaftar',
                    'bound_device_at' => now(),
                ]);
                $cookieToAttach = cookie(
                    self::DEVICE_COOKIE_NAME,
                    $newToken,
                    60 * 24 * 365, // 1 year
                    '/',
                    null,
                    $request->isSecure(),
                    true, // HttpOnly
                    false,
                    'Lax'
                );
            } else {
                $providedHash = $incomingToken !== '' ? hash('sha256', $incomingToken) : '';
                if ($providedHash === '' || ! hash_equals($user->bound_device_token, $providedHash)) {
                    throw new DomainException(
                        'Akun ini terkunci pada perangkat lain. Untuk mencegah titip absen, gunakan HP terdaftar Anda atau minta Admin Sekolah / Wali Kelas untuk Reset Perangkat.'
                    );
                }
            }
        }

        return [
            'cookie' => $cookieToAttach,
            'distance_meters' => $distanceMeters,
        ];
    }

    /**
     * Generates a time-limited, single-use (nonce) HMAC-signed QR payload and crisp SVG data URI.
     *
     * @return array{
     *     payload:string,
     *     qr_data_uri:string,
     *     issued_at:int,
     *     expires_at:int,
     *     ttl:int
     * }
     */
    public function generateToken(
        School $school,
        string $targetType,
        int $entityId,
        ?CarbonInterface $now = null
    ): array {
        $now = $now ? Carbon::instance($now) : now();
        $ttl = $school->attendanceQrTtl();
        $issuedAt = $now->timestamp;
        $typeCode = $targetType === Attendance::TARGET_TEACHER ? 'T' : 'S';
        $nonce = bin2hex(random_bytes(5)); // 10 hex chars one-time nonce

        $base = implode('|', [
            self::PREFIX,
            self::VERSION,
            $school->id,
            $typeCode,
            $entityId,
            $issuedAt,
            $nonce,
        ]);

        $sig = $this->sign($base);
        $payload = "{$base}|{$sig}";

        return [
            'payload' => $payload,
            'qr_data_uri' => $this->renderSvgDataUri($payload),
            'issued_at' => $issuedAt,
            'expires_at' => $issuedAt + $ttl,
            'ttl' => $ttl,
        ];
    }

    /**
     * Verifies a scanned QR payload and records check-in or check-out atomically.
     *
     * @return array{
     *     action:string,
     *     message:string,
     *     target_type:string,
     *     name:string,
     *     meta:string,
     *     photo_url:?string,
     *     status:string,
     *     status_label:string,
     *     status_badge:string,
     *     check_in_at:?string,
     *     check_out_at:?string,
     *     holiday_warning:?string,
     *     attendance_id:int
     * }
     */
    public function verifyAndRecordScan(
        School $school,
        User $scanner,
        string $rawPayload,
        string $mode = 'auto',
        string $method = Attendance::METHOD_QR_CAMERA,
        ?CarbonInterface $now = null
    ): array {
        $now = $now ? Carbon::instance($now) : now();
        $parsed = $this->parseAndValidatePayload($school, $rawPayload, $now);

        $targetType = $parsed['target_type'];
        $entityId = $parsed['entity_id'];
        $nonce = $parsed['nonce'];

        // Role check: teachers may only scan student QR codes; school_admin & principal may scan both
        if ($targetType === Attendance::TARGET_TEACHER && ! $scanner->hasRole('school_admin', 'principal')) {
            throw new DomainException('Hanya Admin Sekolah atau Kepala Sekolah yang dapat memindai QR absensi Guru & Staf.');
        }

        if ($targetType === Attendance::TARGET_STUDENT) {
            $student = Student::withoutSchoolScope()
                ->with('academicClass')
                ->where('school_id', $school->id)
                ->where('id', $entityId)
                ->where('status', 'active')
                ->first();

            if ($student === null) {
                throw new DomainException('Data siswa aktif tidak ditemukan pada sekolah ini.');
            }

            $name = $student->full_name;
            $meta = $student->nis.' · '.($student->academicClass?->name ?? 'Tanpa rombel');
            $photoUrl = $student->photoUrl();
            $classId = $student->class_id;
            $studentId = $student->id;
            $teacherId = null;
        } else {
            $teacher = Teacher::withoutSchoolScope()
                ->where('school_id', $school->id)
                ->where('id', $entityId)
                ->where('status', 'active')
                ->first();

            if ($teacher === null) {
                throw new DomainException('Data guru/staf aktif tidak ditemukan pada sekolah ini.');
            }

            // Layer 5: Anti-Self-Scan Guard
            if ($teacher->user_id !== null && (int) $teacher->user_id === (int) $scanner->id) {
                throw new DomainException('Anda tidak dapat memindai QR absensi milik Anda sendiri. Gunakan akun/perangkat petugas lain.');
            }

            $name = $teacher->full_name;
            $meta = ($teacher->nip_or_nuptk ? $teacher->nip_or_nuptk.' · ' : '').$teacher->position;
            $photoUrl = $teacher->photoUrl();
            $classId = null;
            $studentId = null;
            $teacherId = $teacher->id;
        }

        // Layer 1b: One-Time Nonce Replay Lock (prevents reusing a screenshot or replaying a scanned token)
        $nonceCacheKey = "att_qr_nonce:{$school->id}:{$nonce}";
        if (! Cache::add($nonceCacheKey, 1, $school->attendanceQrTtl() + 60)) {
            throw new DomainException('QR Code ini sudah pernah dipindai. Minta siswa/guru menyegarkan layar QR mereka.');
        }

        $lockKey = "att_scan:{$school->id}:{$targetType}:{$entityId}";
        $lock = Cache::lock($lockKey, 5);
        if (! $lock->get()) {
            Cache::forget($nonceCacheKey);
            throw new DomainException('Absensi untuk akun ini sedang diproses. Coba pindai ulang sebentar lagi.');
        }

        try {
            $todayStr = $now->toDateString();
            $dayStatus = $this->calendarService->dayStatus($school, $now, $targetType);
            $holidayWarning = $dayStatus['is_day_off'] ? 'Catatan: Hari ini tercatat '.$dayStatus['label'] : null;

            $normalizedMethod = in_array($method, [Attendance::METHOD_QR_CAMERA, Attendance::METHOD_QR_SCANNER], true)
                ? $method
                : Attendance::METHOD_QR_CAMERA;

            [$action, $attendance, $message] = DB::transaction(function () use (
                $school,
                $scanner,
                $targetType,
                $studentId,
                $teacherId,
                $classId,
                $name,
                $todayStr,
                $mode,
                $normalizedMethod,
                $now
            ): array {
                $existing = Attendance::withoutSchoolScope()
                    ->where('school_id', $school->id)
                    ->where('attendance_date', $todayStr)
                    ->where('target_type', $targetType)
                    ->when($targetType === Attendance::TARGET_STUDENT, fn ($q) => $q->where('student_id', $studentId))
                    ->when($targetType === Attendance::TARGET_TEACHER, fn ($q) => $q->where('teacher_id', $teacherId))
                    ->lockForUpdate()
                    ->first();

                $action = $this->resolveAction($mode, $existing);

                if ($action === 'check_in') {
                    if ($existing !== null && $existing->check_in_at !== null) {
                        throw new DomainException("{$name} sudah tercatat masuk hari ini pukul {$existing->check_in_at->format('H:i')}.");
                    }

                    $cutoff = Carbon::parse($todayStr.' '.$school->attendanceInCutoff($targetType).':00');
                    $isLate = $now->gt($cutoff);

                    $approvedLate = LeaveRequest::withoutSchoolScope()
                        ->where('school_id', $school->id)
                        ->where('requester_type', $targetType)
                        ->when($targetType === Attendance::TARGET_STUDENT, fn ($q) => $q->where('student_id', $studentId))
                        ->when($targetType === Attendance::TARGET_TEACHER, fn ($q) => $q->where('teacher_id', $teacherId))
                        ->where('category', LeaveRequest::CATEGORY_LATE_ARRIVAL)
                        ->where('status', LeaveRequest::STATUS_APPROVED)
                        ->where('start_date', '<=', $todayStr)
                        ->where('end_date', '>=', $todayStr)
                        ->first();

                    $status = $isLate ? Attendance::STATUS_LATE : Attendance::STATUS_PRESENT;
                    $wasLeaveStatus = $existing !== null && in_array($existing->status, [
                        Attendance::STATUS_SICK,
                        Attendance::STATUS_PERMISSION,
                        Attendance::STATUS_ABSENT,
                    ], true);

                    $note = $wasLeaveStatus ? 'Hadir via QR (sebelumnya '.$existing->statusLabel().')' : $existing?->notes;
                    if ($isLate && $approvedLate !== null) {
                        $note = trim(($note ? $note.' · ' : '').'Terlambat berizin ('.$approvedLate->reason.')');
                    }
                    if ($note !== null) {
                        $note = mb_substr($note, 0, 250);
                    }

                    if ($existing !== null) {
                        $existing->update([
                            'academic_term_id' => $existing->academic_term_id ?? $school->activeTerm()?->id,
                            'class_id' => $classId,
                            'status' => $status,
                            'check_in_at' => $now,
                            'check_in_method' => $normalizedMethod,
                            'notes' => $note,
                            'recorded_by' => $scanner->id,
                        ]);
                        $attendance = $existing->fresh();
                    } else {
                        $attendance = Attendance::withoutSchoolScope()->create([
                            'school_id' => $school->id,
                            'academic_term_id' => $school->activeTerm()?->id,
                            'attendance_date' => $todayStr,
                            'target_type' => $targetType,
                            'student_id' => $studentId,
                            'teacher_id' => $teacherId,
                            'class_id' => $classId,
                            'status' => $status,
                            'check_in_at' => $now,
                            'check_in_method' => $normalizedMethod,
                            'notes' => $note,
                            'recorded_by' => $scanner->id,
                        ]);
                    }

                    $message = $isLate
                        ? "Absen masuk tercatat (Terlambat) pukul {$now->format('H:i')}."
                        : "Absen masuk berhasil pukul {$now->format('H:i')}.";

                    return [$action, $attendance, $message];
                }

                if ($existing === null) {
                    throw new DomainException("{$name} belum melakukan absen masuk hari ini.");
                }
                if ($existing->check_out_at !== null) {
                    throw new DomainException("{$name} sudah tercatat pulang hari ini pukul {$existing->check_out_at->format('H:i')}.");
                }
                if ($existing->check_in_at !== null && $existing->check_in_at->diffInSeconds($now) < 60) {
                    throw new DomainException("{$name} baru saja scan masuk. Tunggu minimal 1 menit untuk scan pulang.");
                }

                $existing->update([
                    'check_out_at' => $now,
                    'check_out_method' => $normalizedMethod,
                    'recorded_by' => $scanner->id,
                ]);
                $attendance = $existing->fresh();
                $message = "Absen pulang berhasil pukul {$now->format('H:i')}.";

                return [$action, $attendance, $message];
            });
        } catch (DomainException $e) {
            // Release nonce only if check-in/out rejected due to temporary cooldown or wrong mode?
            // Keeping nonce burned prevents replay attempts even on failed attempts, which is safer.
            throw $e;
        } finally {
            $lock->release();
        }

        return [
            'action' => $action,
            'message' => $message,
            'target_type' => $targetType,
            'name' => $name,
            'meta' => $meta,
            'photo_url' => $photoUrl,
            'status' => $attendance->status,
            'status_label' => $attendance->statusLabel(),
            'status_badge' => $attendance->statusBadgeClass(),
            'check_in_at' => $attendance->check_in_at?->format('H:i'),
            'check_out_at' => $attendance->check_out_at?->format('H:i'),
            'holiday_warning' => $holidayWarning,
            'attendance_id' => $attendance->id,
        ];
    }

    /**
     * @return array{target_type:string, entity_id:int, issued_at:int, nonce:string}
     */
    private function parseAndValidatePayload(School $school, string $rawPayload, Carbon $now): array
    {
        $trimmed = trim($rawPayload);
        $parts = explode('|', $trimmed);

        if (count($parts) !== 8 || $parts[0] !== self::PREFIX || $parts[1] !== self::VERSION) {
            throw new DomainException('Format QR Code tidak dikenali. Pastikan memindai QR Absensi resmi Aplika.');
        }

        [, , $schoolIdStr, $typeCode, $entityIdStr, $issuedAtStr, $nonce, $providedSig] = $parts;

        $base = implode('|', array_slice($parts, 0, 7));
        $expectedSig = $this->sign($base);
        if (! hash_equals($expectedSig, $providedSig)) {
            throw new DomainException('Tanda tangan QR Code tidak valid atau telah dimodifikasi.');
        }

        if ((int) $schoolIdStr !== (int) $school->id) {
            throw new DomainException('QR Code ini milik sekolah lain dan tidak dapat dipindai di sini.');
        }

        $targetType = match ($typeCode) {
            'S' => Attendance::TARGET_STUDENT,
            'T' => Attendance::TARGET_TEACHER,
            default => throw new DomainException('Jenis pemilik QR tidak valid.'),
        };

        $issuedAt = (int) $issuedAtStr;
        $ttl = $school->attendanceQrTtl();
        // Tight 5-second grace window for network latency / clock skew
        $age = $now->timestamp - $issuedAt;
        if ($age > ($ttl + 5) || $age < -15) {
            throw new DomainException('QR Code sudah kedaluwarsa. Minta siswa/guru menyegarkan layar QR mereka.');
        }

        return [
            'target_type' => $targetType,
            'entity_id' => (int) $entityIdStr,
            'issued_at' => $issuedAt,
            'nonce' => $nonce,
        ];
    }

    private function resolveAction(string $mode, ?Attendance $existing): string
    {
        if ($mode === 'check_in') {
            return 'check_in';
        }
        if ($mode === 'check_out') {
            return 'check_out';
        }

        if ($existing === null || $existing->check_in_at === null) {
            return 'check_in';
        }

        return 'check_out';
    }

    private function renderSvgDataUri(string $payload): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'eccLevel' => EccLevel::M,
            'scale' => 6,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
            'outputBase64' => true,
        ]);

        return (string) (new QRCode($options))->render($payload);
    }

    private function sign(string $base): string
    {
        return substr(hash_hmac('sha256', $base, (string) config('app.key')), 0, 16);
    }
}
