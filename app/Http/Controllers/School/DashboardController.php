<?php

namespace App\Http\Controllers\School;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\Attendance;
use App\Models\ClassSchedule;
use App\Models\ExamEvent;
use App\Models\LeaveRequest;
use App\Models\Opportunity;
use App\Models\Payment;
use App\Models\ReportCard;
use App\Models\StudentBill;
use App\Models\Teacher;
use App\Services\AcademicCalendarService;
use App\Services\AttendanceQrService;
use App\Services\QuotaService;
use App\Services\SchoolOnboardingService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(
        Request $request,
        QuotaService $quotaService,
        AcademicCalendarService $calendarService,
        AttendanceQrService $qrService,
        SchoolOnboardingService $onboardingService
    ): View {
        $user = $request->user();
        $school = $user->school->load('plan');

        if ($user->role === UserRole::Teacher) {
            return $this->teacherDashboard($request, $user, $school, $calendarService, $qrService);
        }
        $usage = $quotaService->usageSummary($school);
        $activeTerm = $school->activeTerm();

        $classesCount = AcademicClass::query()->count();
        $teachersCount = Teacher::query()->where('status', 'active')->count();

        $totalBilled = (float) StudentBill::query()->selectRaw('COALESCE(SUM(amount - discount_amount), 0) as total')->value('total');
        $totalPaid = (float) StudentBill::query()->sum('paid_amount');
        $financeSummary = [
            'month_income' => (float) Payment::query()
                ->whereYear('payment_date', now()->year)
                ->whereMonth('payment_date', now()->month)
                ->sum('amount'),
            'arrears' => max(0.0, $totalBilled - $totalPaid),
        ];

        $todayRecords = Attendance::query()
            ->where('target_type', Attendance::TARGET_STUDENT)
            ->whereDate('attendance_date', now()->toDateString())
            ->get();

        $attendanceToday = [
            'total' => $todayRecords->count(),
            'present' => $todayRecords->whereIn('status', [Attendance::STATUS_PRESENT, Attendance::STATUS_LATE])->count(),
        ];

        $reportSummary = [
            'draft' => ReportCard::query()->where('status', ReportCard::STATUS_DRAFT)->count(),
            'published' => ReportCard::query()->where('status', ReportCard::STATUS_PUBLISHED)->count(),
        ];

        $upcomingExams = ExamEvent::query()
            ->whereDate('end_date', '>=', now()->toDateString())
            ->orderBy('start_date')
            ->limit(3)
            ->get();

        $opportunities = Opportunity::query()
            ->visibleToSchool($school->id)
            ->where('status', Opportunity::STATUS_PUBLISHED)
            ->latest('id')
            ->limit(4)
            ->get();

        $todaySchedulesCount = 0;
        if ($activeTerm && now()->dayOfWeekIso <= 6) {
            $todaySchedulesCount = ClassSchedule::query()
                ->where('academic_term_id', $activeTerm->id)
                ->where('day_of_week', now()->dayOfWeekIso)
                ->count();
        }

        $onboardingProgress = $user->isSchoolAdmin() ? $onboardingService->progress($school) : null;

        return view('school.dashboard', compact(
            'user',
            'school',
            'usage',
            'activeTerm',
            'classesCount',
            'teachersCount',
            'financeSummary',
            'attendanceToday',
            'reportSummary',
            'upcomingExams',
            'opportunities',
            'todaySchedulesCount',
            'onboardingProgress'
        ));
    }

    private function teacherDashboard(
        Request $request,
        \App\Models\User $user,
        \App\Models\School $school,
        AcademicCalendarService $calendarService,
        AttendanceQrService $qrService
    ): View {
        $teacher = $user->teacher;
        $activeTerm = $school->activeTerm();
        $holidayStatus = $calendarService->dayStatus($school, now(), Attendance::TARGET_TEACHER);
        $upcomingCalendar = $calendarService->upcomingEvents($school, Attendance::TARGET_TEACHER, 4);

        $todayAttendance = null;
        $monthSummary = ['present' => 0, 'late' => 0, 'duty' => 0, 'sick' => 0, 'permission' => 0, 'absent' => 0, 'total' => 0];
        $qrToken = null;
        $qrGuardError = null;
        $todaySchedules = collect();
        $homeroomClasses = collect();
        $pendingStudentLeaves = collect();
        $myRecentLeaves = collect();

        if ($teacher !== null) {
            $todayStr = now()->toDateString();
            $todayAttendance = Attendance::query()
                ->where('target_type', Attendance::TARGET_TEACHER)
                ->where('teacher_id', $teacher->id)
                ->where('attendance_date', $todayStr)
                ->first();

            $monthStart = now()->startOfMonth()->toDateString();
            $monthEnd = now()->endOfMonth()->toDateString();
            $statusCounts = DB::table('attendances')
                ->select('status', DB::raw('COUNT(*) as cnt'))
                ->where('school_id', $school->id)
                ->where('target_type', Attendance::TARGET_TEACHER)
                ->where('teacher_id', $teacher->id)
                ->whereBetween('attendance_date', [$monthStart, $monthEnd])
                ->groupBy('status')
                ->pluck('cnt', 'status');

            foreach (['present', 'late', 'duty', 'sick', 'permission', 'absent'] as $st) {
                $monthSummary[$st] = (int) ($statusCounts[$st] ?? 0);
                $monthSummary['total'] += $monthSummary[$st];
            }

            if ($school->hasGeofenceConfigured() || $school->attendance_device_lock) {
                // Defer QR token issuance to AJAX endpoint (so GPS / HttpOnly cookie binding runs cleanly)
                $qrToken = null;
            } else {
                $qrToken = $qrService->generateToken($school, Attendance::TARGET_TEACHER, $teacher->id);
            }

            if ($activeTerm && now()->dayOfWeekIso <= 6) {
                $todaySchedules = ClassSchedule::query()
                    ->with(['subject', 'academicClass'])
                    ->where('academic_term_id', $activeTerm->id)
                    ->where('teacher_id', $teacher->id)
                    ->where('day_of_week', now()->dayOfWeekIso)
                    ->orderBy('start_time')
                    ->get();
            }

            $homeroomClasses = AcademicClass::query()
                ->where('homeroom_teacher_id', $teacher->id)
                ->withCount(['students' => fn ($q) => $q->where('status', 'active')])
                ->orderBy('level')
                ->orderBy('name')
                ->get();

            if ($homeroomClasses->isNotEmpty()) {
                $pendingStudentLeaves = LeaveRequest::query()
                    ->with(['student', 'academicClass'])
                    ->where('requester_type', LeaveRequest::REQUESTER_STUDENT)
                    ->whereIn('class_id', $homeroomClasses->pluck('id'))
                    ->where('status', LeaveRequest::STATUS_PENDING)
                    ->latest('id')
                    ->limit(5)
                    ->get();
            }

            $myRecentLeaves = LeaveRequest::query()
                ->where('requester_type', LeaveRequest::REQUESTER_TEACHER)
                ->where('teacher_id', $teacher->id)
                ->latest('id')
                ->limit(4)
                ->get();
        }

        return view('school.teacher-dashboard', compact(
            'user',
            'school',
            'teacher',
            'activeTerm',
            'holidayStatus',
            'upcomingCalendar',
            'todayAttendance',
            'monthSummary',
            'qrToken',
            'qrGuardError',
            'todaySchedules',
            'homeroomClasses',
            'pendingStudentLeaves',
            'myRecentLeaves'
        ));
    }
}
