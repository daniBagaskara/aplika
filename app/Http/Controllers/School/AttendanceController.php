<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\Attendance;
use App\Models\SchoolUnit;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\AcademicCalendarService;
use App\Services\AttendanceQrService;
use App\Services\AttendanceService;
use App\Services\ProfilePhotoService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Attendance::class);

        $school = $request->user()->school->load('plan');
        $classes = AcademicClass::query()->orderBy('level')->orderBy('name')->get();
        $selectedDate = (string) $request->input('date', now()->toDateString());
        $selectedClassId = $request->integer('class_id') ?: ($classes->first()?->id);

        $students = collect();
        $existingMap = [];

        if ($selectedClassId !== null) {
            $students = Student::query()
                ->where('class_id', $selectedClassId)
                ->where('status', 'active')
                ->orderBy('full_name')
                ->get();

            $existingMap = Attendance::query()
                ->where('target_type', Attendance::TARGET_STUDENT)
                ->where('attendance_date', $selectedDate)
                ->whereIn('student_id', $students->pluck('id'))
                ->get()
                ->keyBy('student_id');
        }

        $statusOptions = Attendance::statusOptions();
        $canTeacherAndRecap = $school->hasFeature('attendance_teacher_recap');

        return view('school.attendance.index', compact(
            'school',
            'classes',
            'selectedDate',
            'selectedClassId',
            'students',
            'existingMap',
            'statusOptions',
            'canTeacherAndRecap'
        ));
    }

    public function storeStudents(Request $request, AttendanceService $attendanceService): RedirectResponse
    {
        Gate::authorize('create', Attendance::class);
        $school = $request->user()->school;

        $validated = $request->validate([
            'attendance_date' => ['required', 'date'],
            'class_id' => ['required', Rule::exists('academic_classes', 'id')->where('school_id', $school->id)],
            'entries' => ['required', 'array', 'min:1'],
        ]);

        try {
            $saved = $attendanceService->saveStudentBatch(
                school: $school,
                classId: (int) $validated['class_id'],
                date: $validated['attendance_date'],
                entries: $validated['entries'],
                recordedBy: $request->user()->id
            );
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('school.attendance.index', [
                'date' => $validated['attendance_date'],
                'class_id' => $validated['class_id'],
            ])
            ->with('success', "Absensi {$saved} siswa pada tanggal {$validated['attendance_date']} berhasil disimpan.");
    }

    public function teachers(Request $request): View
    {
        Gate::authorize('viewAny', Attendance::class);

        $school = $request->user()->school->load('plan');
        $selectedDate = (string) $request->input('date', now()->toDateString());

        $teachers = Teacher::query()
            ->where('status', 'active')
            ->orderBy('full_name')
            ->get();

        $existingMap = Attendance::query()
            ->where('target_type', Attendance::TARGET_TEACHER)
            ->where('attendance_date', $selectedDate)
            ->whereIn('teacher_id', $teachers->pluck('id'))
            ->get()
            ->keyBy('teacher_id');

        $statusOptions = Attendance::statusOptions(true);

        return view('school.attendance.teachers', compact(
            'school',
            'selectedDate',
            'teachers',
            'existingMap',
            'statusOptions'
        ));
    }

    public function storeTeachers(Request $request, AttendanceService $attendanceService): RedirectResponse
    {
        Gate::authorize('create', Attendance::class);
        $school = $request->user()->school;

        $validated = $request->validate([
            'attendance_date' => ['required', 'date'],
            'entries' => ['required', 'array', 'min:1'],
        ]);

        $saved = $attendanceService->saveTeacherBatch(
            school: $school,
            date: $validated['attendance_date'],
            entries: $validated['entries'],
            recordedBy: $request->user()->id
        );

        return redirect()
            ->route('school.attendance.teachers', ['date' => $validated['attendance_date']])
            ->with('success', "Absensi {$saved} guru & staf pada tanggal {$validated['attendance_date']} berhasil disimpan.");
    }

    public function recap(Request $request, AttendanceService $attendanceService): View
    {
        Gate::authorize('viewAny', Attendance::class);

        $school = $request->user()->school->load('plan');
        $classes = AcademicClass::query()->orderBy('level')->orderBy('name')->get();

        $targetType = $request->input('target_type') === Attendance::TARGET_TEACHER
            ? Attendance::TARGET_TEACHER
            : Attendance::TARGET_STUDENT;
        $mode = $request->input('mode') === 'semester' ? 'semester' : 'month';
        $viewMode = ($mode === 'month' && $request->input('view') === 'matrix') ? 'matrix' : 'summary';
        $year = max(2020, min(2035, $request->integer('year') ?: (int) now()->year));
        $month = $mode === 'month' ? max(1, min(12, $request->integer('month') ?: (int) now()->month)) : null;
        $semester = $mode === 'semester' ? ($request->integer('semester') === 2 ? 2 : 1) : null;
        $classId = ($targetType === Attendance::TARGET_STUDENT && $request->filled('class_id'))
            ? $request->integer('class_id')
            : null;

        $recap = $attendanceService->recap(
            school: $school,
            targetType: $targetType,
            year: $year,
            month: $month,
            semester: $semester,
            classId: $classId
        );

        $matrix = ($mode === 'month' && $viewMode === 'matrix')
            ? $attendanceService->dailyMatrix($school, $targetType, $year, (int) $month, $classId)
            : null;

        return view('school.attendance.recap', compact(
            'school',
            'classes',
            'targetType',
            'mode',
            'viewMode',
            'year',
            'month',
            'semester',
            'classId',
            'recap',
            'matrix'
        ));
    }

    public function exportRecap(Request $request, AttendanceService $attendanceService): BinaryFileResponse
    {
        Gate::authorize('viewAny', Attendance::class);

        $school = $request->user()->school;
        $targetType = $request->input('target_type') === Attendance::TARGET_TEACHER
            ? Attendance::TARGET_TEACHER
            : Attendance::TARGET_STUDENT;
        $mode = $request->input('mode') === 'semester' ? 'semester' : 'month';
        $year = max(2020, min(2035, $request->integer('year') ?: (int) now()->year));
        $month = $mode === 'month' ? max(1, min(12, $request->integer('month') ?: (int) now()->month)) : null;
        $semester = $mode === 'semester' ? ($request->integer('semester') === 2 ? 2 : 1) : null;
        $classId = ($targetType === Attendance::TARGET_STUDENT && $request->filled('class_id'))
            ? $request->integer('class_id')
            : null;
        $format = $request->input('format') === 'csv' ? 'csv' : 'xlsx';

        return $attendanceService->exportRecapSpreadsheet(
            school: $school,
            targetType: $targetType,
            year: $year,
            month: $month,
            semester: $semester,
            classId: $classId,
            format: $format
        );
    }

    public function analytics(Request $request, AttendanceService $attendanceService): View
    {
        Gate::authorize('viewAny', Attendance::class);

        $school = $request->user()->school->load('plan');
        $year = $request->integer('year') ?: (int) now()->year;
        $month = $request->filled('month') ? $request->integer('month') : null;
        $unitId = ($school->hasFeature('multi_unit') && $request->filled('unit_id'))
            ? $request->integer('unit_id')
            : null;

        $units = $school->hasFeature('multi_unit') ? SchoolUnit::query()->orderBy('name')->get() : collect();
        $analytics = $attendanceService->analytics($school, $year, $month, $unitId);

        return view('school.attendance.analytics', compact('school', 'year', 'month', 'unitId', 'units', 'analytics'));
    }

    public function scanner(Request $request, AcademicCalendarService $calendarService): View
    {
        Gate::authorize('viewAny', Attendance::class);

        $school = $request->user()->school->load('plan');
        $canTeacherAndRecap = $school->hasFeature('attendance_teacher_recap');
        $holidayStatus = $calendarService->dayStatus($school, now(), Attendance::TARGET_STUDENT);

        $recentScans = Attendance::query()
            ->with(['student', 'teacher', 'academicClass'])
            ->where('attendance_date', now()->toDateString())
            ->whereIn('check_in_method', [Attendance::METHOD_QR_CAMERA, Attendance::METHOD_QR_SCANNER])
            ->when(! $request->user()->hasRole('school_admin', 'principal'), fn ($q) => $q->where('target_type', Attendance::TARGET_STUDENT))
            ->latest('updated_at')
            ->limit(25)
            ->get();

        return view('school.attendance.scanner', compact(
            'school',
            'canTeacherAndRecap',
            'holidayStatus',
            'recentScans'
        ));
    }

    public function scan(Request $request, AttendanceQrService $qrService): JsonResponse
    {
        Gate::authorize('create', Attendance::class);

        $validated = $request->validate([
            'payload' => ['required', 'string', 'max:255'],
            'mode' => ['nullable', Rule::in(['auto', 'check_in', 'check_out'])],
            'method' => ['nullable', Rule::in([Attendance::METHOD_QR_CAMERA, Attendance::METHOD_QR_SCANNER])],
        ]);

        try {
            $result = $qrService->verifyAndRecordScan(
                school: $request->user()->school,
                scanner: $request->user(),
                rawPayload: $validated['payload'],
                mode: $validated['mode'] ?? 'auto',
                method: $validated['method'] ?? Attendance::METHOD_QR_CAMERA
            );
        } catch (DomainException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'ok' => true,
            ...$result,
        ]);
    }

    public function myQr(Request $request, AttendanceQrService $qrService): JsonResponse
    {
        $user = $request->user();
        $teacher = $user->teacher;
        if ($teacher === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Akun Anda belum ditautkan ke data Guru & Staf. Hubungi Admin Sekolah.',
            ], 403)->header('Cache-Control', 'no-store, no-cache, must-revalidate');
        }

        $lat = $request->filled('lat') ? (float) $request->input('lat') : null;
        $lng = $request->filled('lng') ? (float) $request->input('lng') : null;

        try {
            $guard = $qrService->verifyIssuanceGuards($user->school, $user, $request, $lat, $lng);
        } catch (DomainException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422)->header('Cache-Control', 'no-store, no-cache, must-revalidate');
        }

        $token = $qrService->generateToken($user->school, Attendance::TARGET_TEACHER, $teacher->id);

        $response = response()->json([
            'ok' => true,
            'distance_meters' => $guard['distance_meters'],
            ...$token,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');

        if ($guard['cookie'] !== null) {
            $response->withCookie($guard['cookie']);
        }

        return $response;
    }

    public function myPhoto(Request $request, ProfilePhotoService $photos): StreamedResponse
    {
        $teacher = $request->user()->teacher;
        abort_if($teacher === null, 404);

        return $photos->response($teacher->photo_path);
    }

    public function myReport(Request $request, AcademicCalendarService $calendarService): View
    {
        $user = $request->user();
        $school = $user->school->load('plan');
        $teacher = $user->teacher;
        abort_if($teacher === null, 403, 'Akun Anda belum ditautkan ke data Guru & Staf.');

        $year = max(2020, min(2035, $request->integer('year') ?: (int) now()->year));
        $month = max(1, min(12, $request->integer('month') ?: (int) now()->month));

        $periodStart = Carbon::create($year, $month, 1)->startOfMonth();
        $periodEnd = $periodStart->copy()->endOfMonth();

        $records = Attendance::query()
            ->where('target_type', Attendance::TARGET_TEACHER)
            ->where('teacher_id', $teacher->id)
            ->whereBetween('attendance_date', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->orderByDesc('attendance_date')
            ->get();

        $summary = [
            'present' => $records->where('status', Attendance::STATUS_PRESENT)->count(),
            'late' => $records->where('status', Attendance::STATUS_LATE)->count(),
            'duty' => $records->where('status', Attendance::STATUS_DUTY)->count(),
            'sick' => $records->where('status', Attendance::STATUS_SICK)->count(),
            'permission' => $records->where('status', Attendance::STATUS_PERMISSION)->count(),
            'absent' => $records->where('status', Attendance::STATUS_ABSENT)->count(),
            'total' => $records->count(),
        ];

        $effectiveDays = count($calendarService->effectiveDatesBetween($school, $periodStart, $periodEnd, Attendance::TARGET_TEACHER));

        return view('school.attendance.my-report', compact(
            'school',
            'teacher',
            'year',
            'month',
            'records',
            'summary',
            'effectiveDays'
        ));
    }
}
