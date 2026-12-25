<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Services\LeaveRequestService;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeaveRequestController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $school = $user->school->load('plan');
        $isAdminOrPrincipal = $user->hasRole('school_admin', 'principal');
        $teacher = $user->teacher;
        $homeroomClassIds = $teacher
            ? $teacher->homeroomClasses()->pluck('id')->all()
            : [];

        $defaultTab = ($isAdminOrPrincipal || $homeroomClassIds !== []) ? 'students' : 'teachers';
        $tab = $request->input('tab') === 'teachers' ? 'teachers' : ($request->input('tab') === 'students' ? 'students' : $defaultTab);
        $statusFilter = $request->string('status')->trim()->toString();

        // Lightweight pending counts for tab badges
        $pendingStudentCount = LeaveRequest::query()
            ->where('requester_type', LeaveRequest::REQUESTER_STUDENT)
            ->where('status', LeaveRequest::STATUS_PENDING)
            ->when(! $isAdminOrPrincipal, fn ($q) => $q->whereIn('class_id', $homeroomClassIds ?: [0]))
            ->count();

        $pendingTeacherCount = LeaveRequest::query()
            ->where('requester_type', LeaveRequest::REQUESTER_TEACHER)
            ->where('status', LeaveRequest::STATUS_PENDING)
            ->when(! $isAdminOrPrincipal, fn ($q) => $q->where('teacher_id', $teacher?->id ?? 0))
            ->count();

        // Only paginate the currently active tab
        if ($tab === 'teachers') {
            $itemsQuery = LeaveRequest::query()
                ->with(['teacher', 'reviewer'])
                ->where('requester_type', LeaveRequest::REQUESTER_TEACHER)
                ->when(! $isAdminOrPrincipal, fn ($q) => $q->where('teacher_id', $teacher?->id ?? 0))
                ->latest('id');
        } else {
            $itemsQuery = LeaveRequest::query()
                ->with(['student.academicClass', 'academicClass', 'reviewer'])
                ->where('requester_type', LeaveRequest::REQUESTER_STUDENT)
                ->when(! $isAdminOrPrincipal, fn ($q) => $q->whereIn('class_id', $homeroomClassIds ?: [0]))
                ->latest('id');
        }

        if ($statusFilter !== '') {
            $itemsQuery->where('status', $statusFilter);
        }

        $items = $itemsQuery->paginate(20)->withQueryString();
        $teacherCategories = LeaveRequest::categoryOptions(LeaveRequest::REQUESTER_TEACHER);

        return view('school.leaves.index', compact(
            'school',
            'user',
            'teacher',
            'isAdminOrPrincipal',
            'homeroomClassIds',
            'tab',
            'statusFilter',
            'items',
            'pendingStudentCount',
            'pendingTeacherCount',
            'teacherCategories'
        ));
    }

    public function storeTeacher(Request $request, LeaveRequestService $service): RedirectResponse
    {
        $user = $request->user();
        $teacher = $user->teacher;
        if ($teacher === null) {
            return back()->with('error', 'Akun Anda belum ditautkan ke data Guru & Staf. Hubungi Admin Sekolah.');
        }

        $validated = $request->validate([
            'category' => ['required', Rule::in(array_keys(LeaveRequest::categoryOptions(LeaveRequest::REQUESTER_TEACHER)))],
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

        $service->submitForTeacher(
            school: $user->school,
            teacher: $teacher,
            submitter: $user,
            data: $validated,
            attachment: $request->file('attachment')
        );

        return redirect()
            ->route('school.leaves.index', ['tab' => 'teachers'])
            ->with('success', 'Pengajuan izin/dinas Anda berhasil dikirim dan menunggu persetujuan Kepala Sekolah/Admin.');
    }

    public function approve(Request $request, LeaveRequest $leaveRequest, LeaveRequestService $service): RedirectResponse
    {
        $validated = $request->validate([
            'review_notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $service->approve($leaveRequest, $request->user(), $validated['review_notes'] ?? null);
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pengajuan izin disetujui dan otomatis tercatat pada data absensi.');
    }

    public function reject(Request $request, LeaveRequest $leaveRequest, LeaveRequestService $service): RedirectResponse
    {
        $validated = $request->validate([
            'review_notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $service->reject($leaveRequest, $request->user(), $validated['review_notes'] ?? null);
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pengajuan izin telah ditolak.');
    }

    public function attachment(Request $request, LeaveRequest $leaveRequest, LeaveRequestService $service): StreamedResponse
    {
        $user = $request->user();
        $isOwner = $leaveRequest->submitted_by === $user->id
            || ($user->teacher && $leaveRequest->teacher_id === $user->teacher->id);

        if (! $isOwner && ! $service->canReview($user, $leaveRequest)) {
            abort(403, 'Anda tidak memiliki izin mengakses lampiran ini.');
        }

        if (empty($leaveRequest->attachment_path) || ! Storage::disk('local')->exists($leaveRequest->attachment_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($leaveRequest->attachment_path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
