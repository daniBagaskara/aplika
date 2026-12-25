<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AcademicTerm;
use App\Models\Attendance;
use App\Models\ClassSchedule;
use App\Models\ExamCard;
use App\Models\ExamEvent;
use App\Models\ExamSchedule;
use App\Models\LeaveRequest;
use App\Models\Opportunity;
use App\Models\Payment;
use App\Models\ReportCard;
use App\Models\Student;
use App\Models\StudentBill;
use App\Models\StudentGrade;
use App\Services\AcademicCalendarService;
use App\Services\AttendanceQrService;
use App\Services\DocumentSecurityService;
use App\Services\ExamCardPdfService;
use App\Services\LeaveRequestService;
use App\Services\ProfilePhotoService;
use App\Services\ReportCardService;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class StudentPortalController extends Controller
{
    public function dashboard(
        Request $request,
        AcademicCalendarService $calendarService,
        AttendanceQrService $qrService
    ): View {
        $student = $this->resolveStudent($request);
        $school = $student->school;
        $activeTerm = $school->activeTerm();
        $holidayStatus = $calendarService->dayStatus($school, now(), Attendance::TARGET_STUDENT);
        $upcomingCalendar = $calendarService->upcomingEvents($school, Attendance::TARGET_STUDENT, 4);
        $qrToken = $qrService->generateToken($school, Attendance::TARGET_STUDENT, $student->id);

        $todayAttendance = Attendance::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->where('target_type', Attendance::TARGET_STUDENT)
            ->where('student_id', $student->id)
            ->where('attendance_date', now()->toDateString())
            ->first();

        $dayOfWeek = (int) now()->dayOfWeekIso; // 1=Mon .. 7=Sun
        $todaySchedules = collect();
        if ($activeTerm && $student->class_id && $dayOfWeek <= 6) {
            $todaySchedules = ClassSchedule::withoutSchoolScope()
                ->with(['subject', 'teacher'])
                ->where('school_id', $school->id)
                ->where('academic_term_id', $activeTerm->id)
                ->where('class_id', $student->class_id)
                ->where('day_of_week', $dayOfWeek)
                ->orderBy('start_time')
                ->get();
        }

        $avgGrade = $activeTerm
            ? StudentGrade::withoutSchoolScope()
                ->where('school_id', $school->id)
                ->where('academic_term_id', $activeTerm->id)
                ->where('student_id', $student->id)
                ->whereNotNull('final_numeric')
                ->avg('final_numeric')
            : null;

        $attendancePresent = Attendance::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->where('target_type', Attendance::TARGET_STUDENT)
            ->where('student_id', $student->id)
            ->whereIn('status', [Attendance::STATUS_PRESENT, Attendance::STATUS_LATE])
            ->count();
        $attendanceTotal = Attendance::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->where('target_type', Attendance::TARGET_STUDENT)
            ->where('student_id', $student->id)
            ->count();

        $latestOpportunities = Opportunity::query()
            ->visibleToSchool($school->id)
            ->where('status', Opportunity::STATUS_PUBLISHED)
            ->latest('id')
            ->limit(4)
            ->get();

        $unpaidBillsTotal = (float) StudentBill::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->where('student_id', $student->id)
            ->whereIn('status', [StudentBill::STATUS_UNPAID, StudentBill::STATUS_PARTIAL])
            ->selectRaw('COALESCE(SUM((amount - discount_amount) - paid_amount), 0) as total')
            ->value('total');

        $upcomingExamsCount = ExamEvent::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->where('is_published', true)
            ->whereDate('end_date', '>=', now()->toDateString())
            ->count();

        return view('student.dashboard', compact(
            'student',
            'school',
            'activeTerm',
            'holidayStatus',
            'upcomingCalendar',
            'qrToken',
            'todayAttendance',
            'todaySchedules',
            'avgGrade',
            'attendancePresent',
            'attendanceTotal',
            'latestOpportunities',
            'unpaidBillsTotal',
            'upcomingExamsCount'
        ));
    }

    public function attendance(
        Request $request,
        AcademicCalendarService $calendarService,
        AttendanceQrService $qrService
    ): View {
        $student = $this->resolveStudent($request);
        $school = $student->school;

        $year = max(2020, min(2035, $request->integer('year') ?: (int) now()->year));
        $month = max(1, min(12, $request->integer('month') ?: (int) now()->month));

        $periodStart = Carbon::create($year, $month, 1)->startOfMonth();
        $periodEnd = $periodStart->copy()->endOfMonth();

        $records = Attendance::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->where('target_type', Attendance::TARGET_STUDENT)
            ->where('student_id', $student->id)
            ->whereBetween('attendance_date', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->orderByDesc('attendance_date')
            ->get();

        $summary = [
            'present' => $records->where('status', Attendance::STATUS_PRESENT)->count(),
            'late' => $records->where('status', Attendance::STATUS_LATE)->count(),
            'sick' => $records->where('status', Attendance::STATUS_SICK)->count(),
            'permission' => $records->where('status', Attendance::STATUS_PERMISSION)->count(),
            'absent' => $records->where('status', Attendance::STATUS_ABSENT)->count(),
            'total' => $records->count(),
        ];

        $effectiveDays = count($calendarService->effectiveDatesBetween($school, $periodStart, $periodEnd, Attendance::TARGET_STUDENT));
        $holidayStatus = $calendarService->dayStatus($school, now(), Attendance::TARGET_STUDENT);

        $todayAttendance = Attendance::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->where('target_type', Attendance::TARGET_STUDENT)
            ->where('student_id', $student->id)
            ->where('attendance_date', now()->toDateString())
            ->first();

        $qrToken = ($school->hasGeofenceConfigured() || $school->attendance_device_lock)
            ? null
            : $qrService->generateToken($school, Attendance::TARGET_STUDENT, $student->id);

        $leaveRequests = LeaveRequest::withoutSchoolScope()
            ->with('reviewer')
            ->where('school_id', $school->id)
            ->where('requester_type', LeaveRequest::REQUESTER_STUDENT)
            ->where('student_id', $student->id)
            ->latest('id')
            ->limit(25)
            ->get();

        $leaveCategories = LeaveRequest::categoryOptions(LeaveRequest::REQUESTER_STUDENT);

        return view('student.attendance', compact(
            'student',
            'school',
            'year',
            'month',
            'records',
            'summary',
            'effectiveDays',
            'holidayStatus',
            'todayAttendance',
            'qrToken',
            'leaveRequests',
            'leaveCategories'
        ));
    }

    public function attendanceQr(Request $request, AttendanceQrService $qrService): JsonResponse
    {
        $student = $this->resolveStudent($request);
        $school = $student->school;
        $lat = $request->filled('lat') ? (float) $request->input('lat') : null;
        $lng = $request->filled('lng') ? (float) $request->input('lng') : null;

        try {
            $guard = $qrService->verifyIssuanceGuards($school, $request->user(), $request, $lat, $lng);
        } catch (DomainException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422)->header('Cache-Control', 'no-store, no-cache, must-revalidate');
        }

        $token = $qrService->generateToken($school, Attendance::TARGET_STUDENT, $student->id);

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

    public function storeLeaveRequest(Request $request, LeaveRequestService $service): RedirectResponse
    {
        $student = $this->resolveStudent($request);

        $validated = $request->validate([
            'category' => ['required', Rule::in(array_keys(LeaveRequest::categoryOptions(LeaveRequest::REQUESTER_STUDENT)))],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'planned_time' => ['nullable', 'date_format:H:i'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:3072'],
        ]);

        if (Carbon::parse($validated['start_date'])->diffInDays(Carbon::parse($validated['end_date'])) > 60) {
            return back()
                ->withErrors(['end_date' => 'Rentang tanggal pengajuan izin maksimal 60 hari.'])
                ->withInput();
        }

        $service->submitForStudent(
            school: $student->school,
            student: $student,
            submitter: $request->user(),
            data: $validated,
            attachment: $request->file('attachment')
        );

        return redirect()
            ->route('student.attendance')
            ->with('success', 'Pengajuan izin berhasil dikirim ke Wali Kelas untuk persetujuan.');
    }

    public function leaveAttachment(Request $request, LeaveRequest $leaveRequest): Response
    {
        $student = $this->resolveStudent($request);
        if ((int) $leaveRequest->school_id !== (int) $student->school_id
            || (int) $leaveRequest->student_id !== (int) $student->id) {
            abort(403);
        }

        if (empty($leaveRequest->attachment_path) || ! Storage::disk('local')->exists($leaveRequest->attachment_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($leaveRequest->attachment_path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function schedules(Request $request): View
    {
        $student = $this->resolveStudent($request);
        $school = $student->school;
        $terms = AcademicTerm::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->orderByDesc('is_active')
            ->orderByDesc('academic_year')
            ->get();
        $selectedTermId = $request->integer('term_id') ?: ($school->activeTerm()?->id);
        $days = ClassSchedule::dayOptions();

        $schedulesByDay = collect();
        if ($selectedTermId && $student->class_id) {
            $schedulesByDay = ClassSchedule::withoutSchoolScope()
                ->with(['subject', 'teacher'])
                ->where('school_id', $school->id)
                ->where('academic_term_id', $selectedTermId)
                ->where('class_id', $student->class_id)
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get()
                ->groupBy('day_of_week');
        }

        return view('student.schedules', compact('student', 'terms', 'selectedTermId', 'days', 'schedulesByDay'));
    }

    public function grades(Request $request): View
    {
        $student = $this->resolveStudent($request);
        $school = $student->school;
        $terms = AcademicTerm::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->orderByDesc('is_active')
            ->orderByDesc('academic_year')
            ->get();
        $selectedTermId = $request->integer('term_id') ?: ($school->activeTerm()?->id);

        $grades = collect();
        $publishedReport = null;
        if ($selectedTermId) {
            $grades = StudentGrade::withoutSchoolScope()
                ->with('subject')
                ->where('school_id', $school->id)
                ->where('academic_term_id', $selectedTermId)
                ->where('student_id', $student->id)
                ->get()
                ->sortBy(fn ($g) => sprintf('%05d-%s', $g->subject?->sort_order ?? 999, $g->subject?->name ?? ''));

            $publishedReport = ReportCard::withoutSchoolScope()
                ->where('school_id', $school->id)
                ->where('academic_term_id', $selectedTermId)
                ->where('student_id', $student->id)
                ->where('status', ReportCard::STATUS_PUBLISHED)
                ->first();
        }

        $avgScore = $grades->whereNotNull('final_numeric')->avg('final_numeric');

        $allReports = ReportCard::withoutSchoolScope()
            ->with(['academicTerm', 'template'])
            ->where('school_id', $school->id)
            ->where('student_id', $student->id)
            ->where('status', ReportCard::STATUS_PUBLISHED)
            ->latest('published_at')
            ->get();

        return view('student.grades', compact('student', 'terms', 'selectedTermId', 'grades', 'avgScore', 'publishedReport', 'allReports'));
    }

    public function downloadReportPdf(Request $request, ReportCard $reportCard, ReportCardService $service): Response
    {
        $student = $this->resolveStudent($request);

        if ((int) $reportCard->school_id !== (int) $student->school_id
            || (int) $reportCard->student_id !== (int) $student->id
            || ! $reportCard->isPublished()) {
            abort(403, 'Raport belum diterbitkan atau bukan milik Anda.');
        }

        return $service->downloadPdf($reportCard);
    }

    public function exams(Request $request): View
    {
        $student = $this->resolveStudent($request);
        $school = $student->school;
        $hasUnpaidBills = $student->hasUnpaidBills();

        $events = ExamEvent::withoutSchoolScope()
            ->with('academicTerm')
            ->where('school_id', $school->id)
            ->where('is_published', true)
            ->latest('start_date')
            ->get();

        $cardsByEvent = ExamCard::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->where('student_id', $student->id)
            ->get()
            ->keyBy('exam_event_id');

        $schedulesByEvent = collect();
        if ($events->isNotEmpty()) {
            $schedulesByEvent = ExamSchedule::withoutSchoolScope()
                ->with('subject')
                ->where('school_id', $school->id)
                ->whereIn('exam_event_id', $events->pluck('id'))
                ->where(function ($q) use ($student): void {
                    $q->whereNull('class_id');
                    if ($student->class_id) {
                        $q->orWhere('class_id', $student->class_id);
                    }
                })
                ->orderBy('exam_date')
                ->orderBy('start_time')
                ->get()
                ->groupBy('exam_event_id');
        }

        return view('student.exams', compact('student', 'events', 'cardsByEvent', 'schedulesByEvent', 'hasUnpaidBills'));
    }

    public function downloadExamCardPdf(Request $request, ExamCard $examCard, ExamCardPdfService $service): Response
    {
        $student = $this->resolveStudent($request);

        if ((int) $examCard->school_id !== (int) $student->school_id
            || (int) $examCard->student_id !== (int) $student->id) {
            abort(403);
        }

        $event = ExamEvent::withoutSchoolScope()->findOrFail($examCard->exam_event_id);
        if (! $event->is_published) {
            abort(403, 'Kartu ujian belum dipublikasikan.');
        }

        if ($event->require_paid_bills && $student->hasUnpaidBills()) {
            return redirect()
                ->route('student.exams')
                ->with('error', 'Kartu ujian terkunci: selesaikan tunggakan SPP terlebih dahulu.');
        }

        return $service->downloadCardPdf($examCard);
    }

    public function opportunities(Request $request): View
    {
        $student = $this->resolveStudent($request);
        $school = $student->school;
        $tab = $request->string('tab')->trim()->toString() ?: 'all';

        $bookmarkedIds = $student->bookmarkedOpportunities()->pluck('opportunities.id')->all();

        $query = Opportunity::query()
            ->visibleToSchool($school->id)
            ->where('status', Opportunity::STATUS_PUBLISHED)
            ->orderByDesc('is_global')
            ->latest('id');

        if ($tab === 'competition') {
            $query->where('type', Opportunity::TYPE_COMPETITION);
        } elseif ($tab === 'scholarship') {
            $query->where('type', Opportunity::TYPE_SCHOLARSHIP);
        } elseif ($tab === 'saved') {
            $query->whereIn('id', $bookmarkedIds ?: [0]);
        }

        $opportunities = $query->get();

        return view('student.opportunities', compact('student', 'opportunities', 'tab', 'bookmarkedIds'));
    }

    public function toggleBookmark(Request $request, Opportunity $opportunity): RedirectResponse
    {
        $student = $this->resolveStudent($request);
        $school = $student->school;

        if (! $opportunity->is_global && (int) $opportunity->school_id !== (int) $school->id) {
            abort(403);
        }

        $student->bookmarkedOpportunities()->toggle($opportunity->id);

        return back()->with('success', 'Daftar simpanan diperbarui.');
    }

    public function bills(Request $request): View
    {
        $student = $this->resolveStudent($request);
        $bills = StudentBill::withoutSchoolScope()
            ->with(['feeType', 'payments'])
            ->where('school_id', $student->school_id)
            ->where('student_id', $student->id)
            ->latest('due_date')
            ->get();

        return view('student.bills', compact('student', 'bills'));
    }

    public function downloadBillInvoicePdf(Request $request, StudentBill $studentBill, DocumentSecurityService $security): Response
    {
        $student = $this->resolveStudent($request);

        if ((int) $studentBill->school_id !== (int) $student->school_id
            || (int) $studentBill->student_id !== (int) $student->id) {
            abort(403, 'Tagihan ini bukan milik Anda.');
        }

        $school = $student->school;
        $studentBill->load(['student.academicClass', 'feeType', 'payments']);
        $isPaid = $studentBill->status === StudentBill::STATUS_PAID;
        $accent = $isPaid ? '#0D9488' : ($studentBill->status === StudentBill::STATUS_PARTIAL ? '#D97706' : '#DC2626');
        $shortSchool = mb_strtoupper(mb_substr($school->name, 0, 16));
        $label = $isPaid ? "{$shortSchool} • LUNAS" : "{$shortSchool} • {$studentBill->bill_number}";

        $pdf = Pdf::loadView('school.finance.invoice-pdf', [
            'school' => $school,
            'bill' => $studentBill,
            'logoDataUri' => $school->logoBase64DataUri(),
            'security' => $security->pdfSecurityMeta(
                DocumentSecurityService::TYPE_SPP_INVOICE,
                $studentBill->id,
                $studentBill->bill_number,
                $label,
                $accent
            ),
        ])->setPaper('a4', 'portrait');

        $safeNumber = preg_replace('/[^A-Za-z0-9\-_]+/', '-', $studentBill->bill_number);

        return $pdf->stream("invoice-{$safeNumber}.pdf");
    }

    public function downloadPaymentReceiptPdf(Request $request, Payment $payment, DocumentSecurityService $security): Response
    {
        $student = $this->resolveStudent($request);
        $payment->load(['bill.student.academicClass', 'bill.feeType', 'receiver']);

        if ((int) $payment->school_id !== (int) $student->school_id
            || (int) $payment->bill?->student_id !== (int) $student->id) {
            abort(403, 'Kwitansi ini bukan milik Anda.');
        }

        $school = $student->school;
        $isPaid = $payment->bill && $payment->bill->status === StudentBill::STATUS_PAID;
        $accent = $isPaid ? '#0D9488' : '#D97706';
        $shortSchool = mb_strtoupper(mb_substr($school->name, 0, 16));
        $label = $isPaid ? "{$shortSchool} • LUNAS" : "{$shortSchool} • {$payment->receipt_number}";

        $pdf = Pdf::loadView('school.finance.receipt-pdf', [
            'school' => $school,
            'payment' => $payment,
            'logoDataUri' => $school->logoBase64DataUri(),
            'security' => $security->pdfSecurityMeta(
                DocumentSecurityService::TYPE_SPP_RECEIPT,
                $payment->id,
                $payment->receipt_number,
                $label,
                $accent
            ),
        ])->setPaper('a4', 'portrait');

        $safeNumber = preg_replace('/[^A-Za-z0-9\-_]+/', '-', $payment->receipt_number);

        return $pdf->stream("kwitansi-{$safeNumber}.pdf");
    }

    public function profile(Request $request): View
    {
        $student = $this->resolveStudent($request);

        return view('student.profile', compact('student'));
    }

    public function photo(Request $request, ProfilePhotoService $photos): Response
    {
        $student = $this->resolveStudent($request);

        return $photos->response($student->photo_path);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ], [
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Kata sandi saat ini tidak sesuai.']);
        }

        if (Hash::check($validated['password'], $user->password)) {
            return back()->withErrors(['password' => 'Kata sandi baru harus berbeda dari kata sandi sebelumnya.']);
        }

        $user->update([
            'password' => $validated['password'],
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);
        $request->session()->regenerate();

        return back()->with('success', 'Kata sandi diperbarui.');
    }

    private function resolveStudent(Request $request): Student
    {
        $student = Student::withoutSchoolScope()
            ->with(['school.plan', 'academicClass.homeroomTeacher', 'unit'])
            ->where('user_id', $request->user()->id)
            ->first();

        abort_if($student === null, 403, 'Akun ini belum terhubung ke data siswa.');

        return $student;
    }
}
