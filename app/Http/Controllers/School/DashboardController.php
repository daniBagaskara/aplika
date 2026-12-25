<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\Attendance;
use App\Models\ClassSchedule;
use App\Models\ExamEvent;
use App\Models\Opportunity;
use App\Models\Payment;
use App\Models\ReportCard;
use App\Models\StudentBill;
use App\Models\Teacher;
use App\Services\QuotaService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, QuotaService $quotaService): View
    {
        $user = $request->user();
        $school = $user->school->load('plan');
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
            'todaySchedulesCount'
        ));
    }
}
