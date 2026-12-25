<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\Attendance;
use App\Models\SchoolUnit;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\AttendanceService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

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
                ->whereDate('attendance_date', $selectedDate)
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
            ->whereDate('attendance_date', $selectedDate)
            ->whereIn('teacher_id', $teachers->pluck('id'))
            ->get()
            ->keyBy('teacher_id');

        $statusOptions = Attendance::statusOptions();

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
        $year = $request->integer('year') ?: (int) now()->year;
        $month = $mode === 'month' ? ($request->integer('month') ?: (int) now()->month) : null;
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

        return view('school.attendance.recap', compact(
            'school',
            'classes',
            'targetType',
            'mode',
            'year',
            'month',
            'semester',
            'classId',
            'recap'
        ));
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
}
