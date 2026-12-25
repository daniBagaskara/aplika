<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AcademicClass;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\Plan;
use App\Models\School;
use App\Models\SchoolHoliday;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\AcademicCalendarService;
use App\Services\AttendanceQrService;
use App\Services\AttendanceService;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AttendanceEnhancementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    public function test_pwa_manifest_service_worker_and_icons_exist(): void
    {
        $this->assertFileExists(public_path('manifest.webmanifest'));
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('assets/images/icon-192.png'));
        $this->assertFileExists(public_path('assets/images/icon-512.png'));
        $this->assertFileExists(public_path('assets/images/icon-maskable-192.png'));
        $this->assertFileExists(public_path('assets/images/icon-maskable-512.png'));

        $manifest = json_decode((string) file_get_contents(public_path('manifest.webmanifest')), true);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('Aplika', $manifest['short_name']);
        $this->assertSame('#FFFFFF', $manifest['background_color']);
        $purposes = array_column($manifest['icons'], 'purpose');
        $this->assertContains('any', $purposes);
        $this->assertContains('maskable', $purposes);
    }

    public function test_pwa_pdf_download_middleware_converts_inline_pdf_to_attachment(): void
    {
        $middleware = new \App\Http\Middleware\HandlePwaPdfDownload();

        $reqDownload = \Illuminate\Http\Request::create('/siswa/raport/1/pdf?download=1', 'GET');
        $resp = $middleware->handle($reqDownload, fn () => response('%PDF-1.4', 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="raport-1.pdf"',
        ]));
        $this->assertStringStartsWith('attachment;', (string) $resp->headers->get('Content-Disposition'));

        $reqInline = \Illuminate\Http\Request::create('/siswa/raport/1/pdf', 'GET');
        $respInline = $middleware->handle($reqInline, fn () => response('%PDF-1.4', 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="raport-1.pdf"',
        ]));
        $this->assertStringStartsWith('inline;', (string) $respInline->headers->get('Content-Disposition'));
    }

    public function test_academic_calendar_detects_holidays_and_effective_school_days(): void
    {
        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $school = School::factory()->create([
            'plan_id' => $proPlan->id,
            'student_school_days' => [1, 2, 3, 4, 5],
            'teacher_school_days' => [1, 2, 3, 4, 5, 6],
        ]);

        // Wednesday 2026-12-16 is student-only holiday (teacher rapat)
        SchoolHoliday::create([
            'school_id' => $school->id,
            'title' => 'Rapat Dewan Guru',
            'type' => SchoolHoliday::TYPE_ACTIVITY,
            'target_scope' => SchoolHoliday::SCOPE_STUDENT,
            'is_day_off' => true,
            'start_date' => '2026-12-16',
            'end_date' => '2026-12-16',
        ]);

        /** @var AcademicCalendarService $calendar */
        $calendar = app(AcademicCalendarService::class);

        $wed = Carbon::parse('2026-12-16');
        $this->assertTrue($calendar->dayStatus($school, $wed, Attendance::TARGET_STUDENT)['is_day_off']);
        $this->assertFalse($calendar->dayStatus($school, $wed, Attendance::TARGET_TEACHER)['is_day_off']);

        // Saturday 2026-12-19: off for student (5 days), active for teacher (6 days)
        $sat = Carbon::parse('2026-12-19');
        $this->assertTrue($calendar->dayStatus($school, $sat, Attendance::TARGET_STUDENT)['is_day_off']);
        $this->assertFalse($calendar->dayStatus($school, $sat, Attendance::TARGET_TEACHER)['is_day_off']);

        // Effective dates Mon 2026-12-14 .. Sun 2026-12-20
        $studentDates = $calendar->effectiveDatesBetween($school, Carbon::parse('2026-12-14'), Carbon::parse('2026-12-20'), Attendance::TARGET_STUDENT);
        $this->assertCount(4, $studentDates); // Mon, Tue, Thu, Fri (Wed holiday, Sat/Sun off)

        $teacherDates = $calendar->effectiveDatesBetween($school, Carbon::parse('2026-12-14'), Carbon::parse('2026-12-20'), Attendance::TARGET_TEACHER);
        $this->assertCount(6, $teacherDates); // Mon..Sat
    }

    public function test_dynamic_qr_scan_records_checkin_late_checkout_and_enforces_security(): void
    {
        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $school = School::factory()->create([
            'plan_id' => $proPlan->id,
            'attendance_student_in' => '07:15:00',
            'attendance_teacher_in' => '07:00:00',
            'attendance_qr_ttl_seconds' => 60,
        ]);
        $otherSchool = School::factory()->create(['plan_id' => $proPlan->id]);

        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();
        $teacherUser = User::factory()->forSchool($school, UserRole::Teacher)->create();
        $teacher = Teacher::factory()->create(['school_id' => $school->id, 'user_id' => $teacherUser->id]);
        $class = AcademicClass::factory()->create(['school_id' => $school->id, 'homeroom_teacher_id' => $teacher->id]);
        $student = Student::factory()->create(['school_id' => $school->id, 'class_id' => $class->id]);
        $otherStudent = Student::factory()->create(['school_id' => $otherSchool->id]);

        /** @var AttendanceQrService $qrService */
        $qrService = app(AttendanceQrService::class);

        // 1. Late student check-in at 07:30 by teacher scanner
        Carbon::setTestNow(Carbon::parse('2026-12-14 07:30:00'));
        $studentQr = $qrService->generateToken($school, Attendance::TARGET_STUDENT, $student->id);

        $this->actingAs($teacherUser)
            ->postJson(route('school.attendance.scanner.scan'), [
                'payload' => $studentQr['payload'],
                'mode' => 'auto',
                'method' => Attendance::METHOD_QR_CAMERA,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('action', 'check_in')
            ->assertJsonPath('status', Attendance::STATUS_LATE);

        // 2. Auto checkout at 14:05
        Carbon::setTestNow(Carbon::parse('2026-12-14 14:05:00'));
        $studentQrOut = $qrService->generateToken($school, Attendance::TARGET_STUDENT, $student->id);

        $this->actingAs($teacherUser)
            ->postJson(route('school.attendance.scanner.scan'), [
                'payload' => $studentQrOut['payload'],
                'mode' => 'auto',
                'method' => Attendance::METHOD_QR_SCANNER,
            ])
            ->assertOk()
            ->assertJsonPath('action', 'check_out')
            ->assertJsonPath('check_out_at', '14:05');

        // 3. Expired QR is rejected
        $expiredQr = $qrService->generateToken($school, Attendance::TARGET_STUDENT, $student->id, Carbon::parse('2026-12-14 10:00:00'));
        $this->actingAs($admin)
            ->postJson(route('school.attendance.scanner.scan'), [
                'payload' => $expiredQr['payload'],
            ])
            ->assertStatus(422);

        // 4. Cross-tenant QR is rejected
        $otherQr = $qrService->generateToken($otherSchool, Attendance::TARGET_STUDENT, $otherStudent->id);
        $this->actingAs($admin)
            ->postJson(route('school.attendance.scanner.scan'), [
                'payload' => $otherQr['payload'],
            ])
            ->assertStatus(422);

        // 5. Teacher cannot scan teacher QR, but school admin can
        Carbon::setTestNow(Carbon::parse('2026-12-14 06:50:00'));
        $teacherQr = $qrService->generateToken($school, Attendance::TARGET_TEACHER, $teacher->id);

        $this->actingAs($teacherUser)
            ->postJson(route('school.attendance.scanner.scan'), [
                'payload' => $teacherQr['payload'],
            ])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->postJson(route('school.attendance.scanner.scan'), [
                'payload' => $teacherQr['payload'],
            ])
            ->assertOk()
            ->assertJsonPath('status', Attendance::STATUS_PRESENT);

        Carbon::setTestNow();
    }

    public function test_teacher_dashboard_and_student_attendance_portal_work(): void
    {
        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $proPlan->id]);
        $teacherUser = User::factory()->forSchool($school, UserRole::Teacher)->create(['name' => 'Bu Rina']);
        $teacher = Teacher::factory()->create(['school_id' => $school->id, 'user_id' => $teacherUser->id, 'full_name' => 'Bu Rina, S.Pd']);
        $class = AcademicClass::factory()->create(['school_id' => $school->id, 'homeroom_teacher_id' => $teacher->id]);

        $studentUser = User::factory()->forSchool($school, UserRole::Student)->create();
        $student = Student::factory()->create(['school_id' => $school->id, 'class_id' => $class->id, 'user_id' => $studentUser->id]);

        // Teacher sees dedicated teacher dashboard (not SPP finance KPIs)
        $this->actingAs($teacherUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Absensi &amp; QR Saya Hari Ini', false)
            ->assertDontSee('SPP bulan ini');

        $this->actingAs($teacherUser)
            ->getJson(route('school.attendance.my-qr'))
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->actingAs($teacherUser)
            ->get(route('school.attendance.my-report'))
            ->assertOk()
            ->assertSee('Laporan absensi saya');

        // Student portal attendance & QR
        $this->actingAs($studentUser)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('QR Absensi');

        $this->actingAs($studentUser)
            ->get(route('student.attendance'))
            ->assertOk()
            ->assertSee('QR Absensi Saya');

        $this->actingAs($studentUser)
            ->getJson(route('student.attendance.qr'))
            ->assertOk()
            ->assertJsonPath('ok', true);
    }

    public function test_leave_request_approval_by_homeroom_teacher_and_admin_syncs_attendance_skipping_holidays(): void
    {
        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $school = School::factory()->create([
            'plan_id' => $proPlan->id,
            'student_school_days' => [1, 2, 3, 4, 5],
            'teacher_school_days' => [1, 2, 3, 4, 5],
        ]);

        // Holiday on Tue 2026-12-15
        SchoolHoliday::create([
            'school_id' => $school->id,
            'title' => 'Libur Khusus',
            'type' => SchoolHoliday::TYPE_SCHOOL_HOLIDAY,
            'target_scope' => SchoolHoliday::SCOPE_ALL,
            'is_day_off' => true,
            'start_date' => '2026-12-15',
            'end_date' => '2026-12-15',
        ]);

        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();
        $waliUser = User::factory()->forSchool($school, UserRole::Teacher)->create();
        $wali = Teacher::factory()->create(['school_id' => $school->id, 'user_id' => $waliUser->id]);
        $otherTeacherUser = User::factory()->forSchool($school, UserRole::Teacher)->create();
        Teacher::factory()->create(['school_id' => $school->id, 'user_id' => $otherTeacherUser->id]);

        $class = AcademicClass::factory()->create(['school_id' => $school->id, 'homeroom_teacher_id' => $wali->id]);
        $studentUser = User::factory()->forSchool($school, UserRole::Student)->create();
        $student = Student::factory()->create(['school_id' => $school->id, 'class_id' => $class->id, 'user_id' => $studentUser->id]);

        // Student submits 3-day sick leave Mon..Wed (Tue is holiday)
        $this->actingAs($studentUser)
            ->post(route('student.leaves.store'), [
                'category' => LeaveRequest::CATEGORY_SICK,
                'start_date' => '2026-12-14',
                'end_date' => '2026-12-16',
                'reason' => 'Demam tinggi, istirahat di rumah',
            ])
            ->assertRedirect(route('student.attendance'));

        $studentLeave = LeaveRequest::withoutSchoolScope()->where('student_id', $student->id)->firstOrFail();

        // Other teacher (not homeroom) gets 403
        $this->actingAs($otherTeacherUser)
            ->post(route('school.leaves.approve', $studentLeave))
            ->assertForbidden();

        // Homeroom teacher approves -> syncs Mon & Wed only (skips Tue holiday)
        $this->actingAs($waliUser)
            ->post(route('school.leaves.approve', $studentLeave))
            ->assertRedirect();

        $this->assertDatabaseHas('attendances', [
            'student_id' => $student->id,
            'attendance_date' => '2026-12-14 00:00:00',
            'status' => Attendance::STATUS_SICK,
        ]);
        $this->assertDatabaseMissing('attendances', [
            'student_id' => $student->id,
            'attendance_date' => '2026-12-15 00:00:00',
        ]);
        $this->assertDatabaseHas('attendances', [
            'student_id' => $student->id,
            'attendance_date' => '2026-12-16 00:00:00',
            'status' => Attendance::STATUS_SICK,
        ]);

        // Teacher submits Duty leave -> Admin approves -> counted as present in recap
        $this->actingAs($waliUser)
            ->post(route('school.leaves.teachers.store'), [
                'category' => LeaveRequest::CATEGORY_DUTY,
                'start_date' => '2026-12-17',
                'end_date' => '2026-12-17',
                'reason' => 'Workshop Kurikulum Dinas Pendidikan',
            ])
            ->assertRedirect();

        $teacherLeave = LeaveRequest::withoutSchoolScope()->where('teacher_id', $wali->id)->firstOrFail();

        $this->actingAs($admin)
            ->post(route('school.leaves.approve', $teacherLeave))
            ->assertRedirect();

        $this->assertDatabaseHas('attendances', [
            'teacher_id' => $wali->id,
            'attendance_date' => '2026-12-17 00:00:00',
            'status' => Attendance::STATUS_DUTY,
        ]);

        /** @var AttendanceService $attendanceService */
        $attendanceService = app(AttendanceService::class);
        $recap = $attendanceService->recap($school, Attendance::TARGET_TEACHER, 2026, 12);
        $waliRow = collect($recap['rows'])->firstWhere('name', $wali->full_name);
        $this->assertNotNull($waliRow);
        $this->assertSame(1, $waliRow['duty']);
        $this->assertSame(100.0, $waliRow['rate']);

        // Re-approving an already processed leave returns redirect + error flash (NOT 403)
        $this->actingAs($admin)
            ->post(route('school.leaves.approve', $teacherLeave))
            ->assertRedirect()
            ->assertSessionHas('error');

        // Recap page renders Dinas column and Hari Efektif badge
        $this->actingAs($admin)
            ->get(route('school.attendance.recap', [
                'target_type' => 'teacher',
                'mode' => 'month',
                'year' => 2026,
                'month' => 12,
            ]))
            ->assertOk()
            ->assertSee('Tugas Dinas Luar')
            ->assertSee('hari efektif');
    }

    public function test_anti_proxy_one_time_nonce_replay_and_anti_self_scan(): void
    {
        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $proPlan->id]);
        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();
        $adminTeacher = Teacher::factory()->create(['school_id' => $school->id, 'user_id' => $admin->id]);
        $student = Student::factory()->create(['school_id' => $school->id]);

        /** @var AttendanceQrService $qrService */
        $qrService = app(AttendanceQrService::class);

        // 1. One-time nonce prevents replaying the exact same QR payload
        $qr = $qrService->generateToken($school, Attendance::TARGET_STUDENT, $student->id);
        $this->actingAs($admin)
            ->postJson(route('school.attendance.scanner.scan'), ['payload' => $qr['payload']])
            ->assertOk();

        $this->actingAs($admin)
            ->postJson(route('school.attendance.scanner.scan'), ['payload' => $qr['payload']])
            ->assertStatus(422)
            ->assertJsonFragment(['ok' => false]);

        // 2. Anti-self-scan prevents scanning your own teacher QR
        $ownQr = $qrService->generateToken($school, Attendance::TARGET_TEACHER, $adminTeacher->id);
        $this->actingAs($admin)
            ->postJson(route('school.attendance.scanner.scan'), ['payload' => $ownQr['payload']])
            ->assertStatus(422)
            ->assertJsonFragment(['ok' => false]);
    }

    public function test_device_binding_and_geofencing_and_device_reset(): void
    {
        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $school = School::factory()->create([
            'plan_id' => $proPlan->id,
            'attendance_device_lock' => true,
            'attendance_geofence_enabled' => true,
            'attendance_latitude' => -6.917464,
            'attendance_longitude' => 107.619123,
            'attendance_radius_meters' => 150,
        ]);

        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();
        $studentUser = User::factory()->forSchool($school, UserRole::Student)->create();
        $student = Student::factory()->create(['school_id' => $school->id, 'user_id' => $studentUser->id]);

        // 1. Missing GPS coords rejected (422)
        $this->actingAs($studentUser)
            ->getJson(route('student.attendance.qr'))
            ->assertStatus(422);

        // 2. Coordinates outside radius (~1.1 km away) rejected
        $this->actingAs($studentUser)
            ->getJson(route('student.attendance.qr', ['lat' => -6.927464, 'lng' => 107.619123]))
            ->assertStatus(422);

        // 3. Failed GPS checks must NEVER prematurely bind the device token!
        $this->assertNull($studentUser->fresh()->bound_device_token);

        // Valid coordinates inside radius (~20m away) succeeds & binds device
        $resp = $this->actingAs($studentUser)
            ->getJson(route('student.attendance.qr', ['lat' => -6.917500, 'lng' => 107.619123]))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertCookie(AttendanceQrService::DEVICE_COOKIE_NAME);

        // 4. Another device (without the bound cookie) is blocked even inside radius!
        $this->actingAs($studentUser)
            ->getJson(route('student.attendance.qr', ['lat' => -6.917500, 'lng' => 107.619123]))
            ->assertStatus(422);

        // 5. Admin resets student's bound device -> new device can bind again
        $this->actingAs($admin)
            ->post(route('school.student-accounts.reset-device', $student))
            ->assertRedirect();

        $studentUser->refresh();
        $this->assertNull($studentUser->bound_device_token);

        $this->actingAs($studentUser)
            ->getJson(route('student.attendance.qr', ['lat' => -6.917500, 'lng' => 107.619123]))
            ->assertOk()
            ->assertJsonPath('ok', true);
    }

    public function test_date_range_limits_clamping_local_scanner_asset_and_settings_preservation(): void
    {
        $this->assertFileExists(public_path('assets/vendor/html5-qrcode/html5-qrcode.min.js'));

        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $school = School::factory()->create([
            'plan_id' => $proPlan->id,
            'attendance_student_in' => '06:45:00',
            'student_school_days' => [1, 2, 3, 4, 5, 6],
        ]);
        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();
        $studentUser = User::factory()->forSchool($school, UserRole::Student)->create();
        Student::factory()->create(['school_id' => $school->id, 'user_id' => $studentUser->id]);

        // 1. Massive leave date range (> 60 days) rejected
        $this->actingAs($studentUser)
            ->post(route('student.leaves.store'), [
                'category' => LeaveRequest::CATEGORY_SICK,
                'start_date' => '2026-01-01',
                'end_date' => '2028-01-01',
                'reason' => 'Rentang tidak wajar',
            ])
            ->assertSessionHasErrors('end_date');

        // 2. Massive calendar range (> 366 days) rejected
        $this->actingAs($admin)
            ->post(route('school.calendar.store'), [
                'title' => 'Libur 5 Tahun',
                'type' => SchoolHoliday::TYPE_SCHOOL_HOLIDAY,
                'target_scope' => SchoolHoliday::SCOPE_ALL,
                'start_date' => '2026-01-01',
                'end_date' => '2031-01-01',
            ])
            ->assertSessionHasErrors('end_date');

        // 3. Invalid month/year query params clamped safely without crash
        $this->actingAs($studentUser)
            ->get(route('student.attendance', ['month' => 999, 'year' => 99999]))
            ->assertOk();

        // 4. Partial PUT /school/settings without attendance fields preserves custom school hours & days
        $this->actingAs($admin)
            ->put(route('school.settings.update'), [
                'name' => $school->name,
                'npsn_or_code' => $school->npsn_or_code,
                'active_academic_year' => $school->active_academic_year,
                'ppdb_wave_label' => $school->ppdb_wave_label,
                'letter_number_format' => $school->letter_number_format,
                'signatory_title' => $school->signatory_title,
            ])
            ->assertRedirect();

        $school->refresh();
        $this->assertSame('06:45', $school->attendanceInCutoff('student'));
        $this->assertSame([1, 2, 3, 4, 5, 6], $school->effectiveSchoolDays('student'));
    }

    public function test_standalone_kiosk_scanner_daily_matrix_and_excel_export_work(): void
    {
        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $proPlan->id]);
        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();
        $class = AcademicClass::factory()->create(['school_id' => $school->id, 'name' => '7A']);
        $student = Student::factory()->create(['school_id' => $school->id, 'class_id' => $class->id, 'full_name' => 'Budi Santoso']);

        Attendance::create([
            'school_id' => $school->id,
            'attendance_date' => '2026-12-14',
            'target_type' => Attendance::TARGET_STUDENT,
            'student_id' => $student->id,
            'class_id' => $class->id,
            'status' => Attendance::STATUS_PRESENT,
            'check_in_at' => '2026-12-14 07:05:00',
            'check_in_method' => Attendance::METHOD_QR_CAMERA,
        ]);

        // 1. Standalone Kiosk Scanner has NO dashboard sidebar
        $this->actingAs($admin)
            ->get(route('school.attendance.scanner'))
            ->assertOk()
            ->assertSee('KIOSK QR')
            ->assertDontSee('aplikaSidebar');

        // 2. Recap Daily Matrix (1..31) renders cleanly
        $this->actingAs($admin)
            ->get(route('school.attendance.recap', [
                'target_type' => 'student',
                'mode' => 'month',
                'view' => 'matrix',
                'year' => 2026,
                'month' => 12,
            ]))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('att-cell-H');

        // 3. Export Excel (.xlsx) & CSV return downloadable spreadsheets
        $xlsxResp = $this->actingAs($admin)
            ->get(route('school.attendance.recap.export', [
                'target_type' => 'student',
                'mode' => 'month',
                'year' => 2026,
                'month' => 12,
                'format' => 'xlsx',
            ]));
        $xlsxResp->assertOk();
        $this->assertStringContainsString('.xlsx', (string) $xlsxResp->headers->get('content-disposition'));

        $csvResp = $this->actingAs($admin)
            ->get(route('school.attendance.recap.export', [
                'target_type' => 'student',
                'mode' => 'month',
                'year' => 2026,
                'month' => 12,
                'format' => 'csv',
            ]));
        $csvResp->assertOk();
        $this->assertStringContainsString('.csv', (string) $csvResp->headers->get('content-disposition'));
    }
}
