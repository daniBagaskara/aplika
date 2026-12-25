<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\AcademicTerm;
use App\Models\ExamCard;
use App\Models\ExamEvent;
use App\Models\ExamProctorAssignment;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\ExamCardPdfService;
use App\Services\ExamDistributionService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ExamController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ExamEvent::class);
        $school = $request->user()->school;

        $events = ExamEvent::query()
            ->with('academicTerm')
            ->withCount(['schedules', 'cards', 'sessions', 'rooms'])
            ->latest('start_date')
            ->get();

        $terms = AcademicTerm::query()->orderByDesc('is_active')->orderByDesc('academic_year')->get();
        $typeOptions = ExamEvent::typeOptions();

        return view('school.exams.index', compact('school', 'events', 'terms', 'typeOptions'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', ExamEvent::class);
        $school = $request->user()->school;

        $validated = $request->validate([
            'academic_term_id' => ['required', Rule::exists('academic_terms', 'id')->where('school_id', $school->id)],
            'title' => ['required', 'string', 'max:120'],
            'exam_type' => ['required', Rule::in(array_keys(ExamEvent::typeOptions()))],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'target_cohort_year' => ['nullable', 'string', 'max:10'],
            'target_level' => ['nullable', 'string', 'max:40'],
            'card_note' => ['nullable', 'string', 'max:500'],
        ]);

        $event = ExamEvent::query()->create([
            ...$validated,
            'school_id' => $school->id,
            'is_published' => $request->boolean('is_published'),
            'require_paid_bills' => $request->boolean('require_paid_bills', $school->require_paid_for_exam_card),
        ]);

        return redirect()->route('school.exams.show', $event)->with('success', "Event ujian {$event->title} dibuat.");
    }

    public function show(ExamEvent $examEvent): View
    {
        Gate::authorize('view', $examEvent);
        $examEvent->load([
            'academicTerm',
            'sessions',
            'rooms',
            'schedules.subject',
            'schedules.academicClass',
            'schedules.session',
            'proctorAssignments.teacher',
            'proctorAssignments.room',
            'proctorAssignments.session',
        ]);

        $cards = ExamCard::query()
            ->with(['student.academicClass', 'session', 'examRoom'])
            ->where('exam_event_id', $examEvent->id)
            ->orderBy('exam_session_id')
            ->orderBy('exam_room_id')
            ->orderBy('seat_number')
            ->orderBy('participant_number')
            ->get();

        $classes = AcademicClass::query()->orderBy('level')->orderBy('name')->get();
        $subjects = Subject::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $teachers = Teacher::query()->where('status', 'active')->orderBy('full_name')->get();

        $roomCapacitySum = (int) $examEvent->rooms->sum('capacity');
        $sessionCount = max(1, $examEvent->sessions->count());
        $totalCapacity = $roomCapacitySum * $sessionCount;
        $placedCount = $cards->whereNotNull('exam_room_id')->count();

        return view('school.exams.show', [
            'event' => $examEvent,
            'cards' => $cards,
            'classes' => $classes,
            'subjects' => $subjects,
            'teachers' => $teachers,
            'totalCapacity' => $totalCapacity,
            'placedCount' => $placedCount,
        ]);
    }

    public function toggleSettings(Request $request, ExamEvent $examEvent): RedirectResponse
    {
        Gate::authorize('update', $examEvent);

        $examEvent->update([
            'is_published' => $request->boolean('is_published'),
            'require_paid_bills' => $request->boolean('require_paid_bills'),
            'card_note' => $request->input('card_note'),
        ]);

        return back()->with('success', 'Pengaturan ujian diperbarui.');
    }

    public function storeSession(Request $request, ExamEvent $examEvent): RedirectResponse
    {
        Gate::authorize('update', $examEvent);
        $school = $request->user()->school;

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:60',
                Rule::unique('exam_sessions', 'name')->where('exam_event_id', $examEvent->id),
            ],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:99'],
        ], [
            'name.unique' => 'Nama sesi tersebut sudah ada di event ujian ini.',
        ]);

        ExamSession::query()->create([
            'school_id' => $school->id,
            'exam_event_id' => $examEvent->id,
            'name' => $validated['name'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'sort_order' => (int) ($validated['sort_order'] ?? ($examEvent->sessions()->count() + 1)),
        ]);

        return back()->with('success', "Sesi {$validated['name']} ditambahkan.");
    }

    public function destroySession(ExamEvent $examEvent, ExamSession $examSession): RedirectResponse
    {
        Gate::authorize('update', $examEvent);
        if ((int) $examSession->exam_event_id !== (int) $examEvent->id) {
            abort(404);
        }
        $examSession->delete();

        return back()->with('success', 'Sesi ujian dihapus.');
    }

    public function storeRoom(Request $request, ExamEvent $examEvent): RedirectResponse
    {
        Gate::authorize('update', $examEvent);
        $school = $request->user()->school;

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:60',
                Rule::unique('exam_rooms', 'name')->where('exam_event_id', $examEvent->id),
            ],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'location' => ['nullable', 'string', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:999'],
        ], [
            'name.unique' => 'Nama ruang tersebut sudah ada di event ujian ini.',
        ]);

        ExamRoom::query()->create([
            'school_id' => $school->id,
            'exam_event_id' => $examEvent->id,
            'name' => $validated['name'],
            'capacity' => (int) $validated['capacity'],
            'location' => $validated['location'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? ($examEvent->rooms()->count() + 1)),
        ]);

        return back()->with('success', "Ruang {$validated['name']} (kapasitas {$validated['capacity']}) ditambahkan.");
    }

    public function destroyRoom(ExamEvent $examEvent, ExamRoom $examRoom): RedirectResponse
    {
        Gate::authorize('update', $examEvent);
        if ((int) $examRoom->exam_event_id !== (int) $examEvent->id) {
            abort(404);
        }
        $examRoom->delete();

        return back()->with('success', 'Ruang ujian dihapus.');
    }

    public function autoDistribute(
        Request $request,
        ExamEvent $examEvent,
        ExamDistributionService $distributionService
    ): RedirectResponse {
        Gate::authorize('update', $examEvent);
        $school = $request->user()->school;

        $validated = $request->validate([
            'class_id' => ['nullable', Rule::exists('academic_classes', 'id')->where('school_id', $school->id)],
            'strategy' => ['required', Rule::in(['interleaved', 'sequential'])],
            'overwrite_existing' => ['nullable', 'boolean'],
        ]);

        $query = Student::query()->with('academicClass')->where('status', 'active');
        if (! empty($validated['class_id'])) {
            $query->where('class_id', (int) $validated['class_id']);
        } elseif ($examEvent->target_cohort_year) {
            $query->where('cohort_year', $examEvent->target_cohort_year);
        }
        if ($examEvent->target_level && empty($validated['class_id'])) {
            $query->whereHas('academicClass', fn ($q) => $q->where('level', $examEvent->target_level));
        }

        $students = $query->orderBy('full_name')->get();

        try {
            $result = $distributionService->autoDistribute(
                event: $examEvent,
                students: $students,
                strategy: $validated['strategy'],
                overwriteExisting: $request->boolean('overwrite_existing', true)
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with(
            'success',
            "Distribusi selesai: {$result['assigned']} siswa ditempatkan ({$result['created']} kartu baru, {$result['updated']} diperbarui) dari kapasitas {$result['total_capacity']} kursi."
        );
    }

    public function storeProctor(
        Request $request,
        ExamEvent $examEvent,
        ExamDistributionService $distributionService
    ): RedirectResponse {
        Gate::authorize('update', $examEvent);
        $school = $request->user()->school;

        $validated = $request->validate([
            'exam_date' => ['required', 'date'],
            'exam_session_id' => ['required', Rule::exists('exam_sessions', 'id')->where('exam_event_id', $examEvent->id)->where('school_id', $school->id)],
            'exam_room_id' => ['required', Rule::exists('exam_rooms', 'id')->where('exam_event_id', $examEvent->id)->where('school_id', $school->id)],
            'teacher_id' => ['required', Rule::exists('teachers', 'id')->where('school_id', $school->id)],
            'role' => ['required', Rule::in([ExamProctorAssignment::ROLE_PRIMARY, ExamProctorAssignment::ROLE_ASSISTANT])],
            'notes' => ['nullable', 'string', 'max:200'],
        ]);

        try {
            $distributionService->assignProctor(
                event: $examEvent,
                sessionId: (int) $validated['exam_session_id'],
                roomId: (int) $validated['exam_room_id'],
                teacherId: (int) $validated['teacher_id'],
                examDate: $validated['exam_date'],
                role: $validated['role'],
                notes: $validated['notes'] ?? null
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pengawas ujian berhasil ditugaskan.');
    }

    public function destroyProctor(ExamEvent $examEvent, ExamProctorAssignment $assignment): RedirectResponse
    {
        Gate::authorize('update', $examEvent);
        if ((int) $assignment->exam_event_id !== (int) $examEvent->id) {
            abort(404);
        }
        $assignment->delete();

        return back()->with('success', 'Penugasan pengawas dihapus.');
    }

    public function storeSchedule(Request $request, ExamEvent $examEvent): RedirectResponse
    {
        Gate::authorize('update', $examEvent);
        $school = $request->user()->school;

        $validated = $request->validate([
            'subject_id' => ['required', Rule::exists('subjects', 'id')->where('school_id', $school->id)],
            'exam_session_id' => ['nullable', Rule::exists('exam_sessions', 'id')->where('exam_event_id', $examEvent->id)->where('school_id', $school->id)],
            'class_id' => ['nullable', Rule::exists('academic_classes', 'id')->where('school_id', $school->id)],
            'level' => ['nullable', 'string', 'max:40'],
            'exam_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'room' => ['nullable', 'string', 'max:60'],
        ]);

        ExamSchedule::query()->create([
            ...$validated,
            'school_id' => $school->id,
            'exam_event_id' => $examEvent->id,
        ]);

        return back()->with('success', 'Jadwal ujian ditambahkan.');
    }

    public function destroySchedule(ExamEvent $examEvent, ExamSchedule $examSchedule): RedirectResponse
    {
        Gate::authorize('update', $examEvent);
        if ((int) $examSchedule->exam_event_id !== (int) $examEvent->id) {
            abort(404);
        }
        $examSchedule->delete();

        return back()->with('success', 'Jadwal ujian dihapus.');
    }

    public function issueCards(Request $request, ExamEvent $examEvent, ExamCardPdfService $service): RedirectResponse
    {
        Gate::authorize('update', $examEvent);

        $query = Student::query()->where('status', 'active');

        if ($request->filled('class_id')) {
            $query->where('class_id', $request->integer('class_id'));
        } elseif ($examEvent->target_cohort_year) {
            $query->where('cohort_year', $examEvent->target_cohort_year);
        }

        if ($examEvent->target_level && ! $request->filled('class_id')) {
            $query->whereHas('academicClass', fn ($q) => $q->where('level', $examEvent->target_level));
        }

        $students = $query->orderBy('full_name')->get();
        $issued = $service->issueCardsForEvent($examEvent, $students, $request->input('default_room'));

        return back()->with('success', "{$issued} kartu ujian diterbitkan.");
    }

    public function cardPdf(ExamCard $examCard, ExamCardPdfService $service): Response
    {
        Gate::authorize('view', $examCard);

        return $service->downloadCardPdf($examCard);
    }

    public function cardsBulkPdf(Request $request, ExamEvent $examEvent, ExamCardPdfService $service): Response
    {
        Gate::authorize('view', $examEvent);

        return $service->downloadBulkCardsPdf(
            event: $examEvent,
            classId: $request->filled('class_id') ? $request->integer('class_id') : null,
            roomId: $request->filled('exam_room_id') ? $request->integer('exam_room_id') : null,
            sessionId: $request->filled('exam_session_id') ? $request->integer('exam_session_id') : null,
        );
    }

    public function attendanceSheetPdf(Request $request, ExamEvent $examEvent, ExamCardPdfService $service): Response
    {
        Gate::authorize('view', $examEvent);

        $room = $this->resolveEventRoom($examEvent, $request->integer('exam_room_id'));
        $session = $request->filled('exam_session_id')
            ? $this->resolveEventSession($examEvent, $request->integer('exam_session_id'))
            : null;
        $subject = $request->filled('subject_id')
            ? Subject::query()->where('school_id', $examEvent->school_id)->find($request->integer('subject_id'))
            : null;

        return $service->downloadAttendanceSheetPdf($examEvent, $room, $session, $request->input('exam_date'), $subject);
    }

    public function deskCardsPdf(Request $request, ExamEvent $examEvent, ExamCardPdfService $service): Response
    {
        Gate::authorize('view', $examEvent);

        $room = $this->resolveEventRoom($examEvent, $request->integer('exam_room_id'));
        $session = $request->filled('exam_session_id')
            ? $this->resolveEventSession($examEvent, $request->integer('exam_session_id'))
            : null;

        return $service->downloadDeskCardsPdf($examEvent, $room, $session);
    }

    public function minutesPdf(Request $request, ExamEvent $examEvent, ExamCardPdfService $service): Response
    {
        Gate::authorize('view', $examEvent);

        $room = $this->resolveEventRoom($examEvent, $request->integer('exam_room_id'));
        $session = $request->filled('exam_session_id')
            ? $this->resolveEventSession($examEvent, $request->integer('exam_session_id'))
            : null;
        $subject = $request->filled('subject_id')
            ? Subject::query()->where('school_id', $examEvent->school_id)->find($request->integer('subject_id'))
            : null;

        return $service->downloadMinutesPdf($examEvent, $room, $session, $request->input('exam_date'), $subject);
    }

    public function destroy(ExamEvent $examEvent): RedirectResponse
    {
        Gate::authorize('delete', $examEvent);
        $examEvent->delete();

        return redirect()->route('school.exams.index')->with('success', 'Event ujian dihapus.');
    }

    private function resolveEventRoom(ExamEvent $event, int $roomId): ExamRoom
    {
        abort_if($roomId <= 0, 422, 'Pilih ruang ujian terlebih dahulu.');

        return ExamRoom::query()
            ->where('school_id', $event->school_id)
            ->where('exam_event_id', $event->id)
            ->findOrFail($roomId);
    }

    private function resolveEventSession(ExamEvent $event, int $sessionId): ExamSession
    {
        return ExamSession::query()
            ->where('school_id', $event->school_id)
            ->where('exam_event_id', $event->id)
            ->findOrFail($sessionId);
    }
}
