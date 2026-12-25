<?php

namespace App\Services;

use App\Models\ExamCard;
use App\Models\ExamEvent;
use App\Models\ExamProctorAssignment;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\Student;
use App\Models\Subject;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ExamCardPdfService
{
    /**
     * @param  Collection<int, Student>  $students
     */
    public function issueCardsForEvent(ExamEvent $event, Collection $students, ?string $defaultRoom = null): int
    {
        $issued = 0;

        DB::transaction(function () use ($event, $students, $defaultRoom, &$issued): void {
            $seq = (int) ExamCard::withoutSchoolScope()
                ->where('exam_event_id', $event->id)
                ->count();

            foreach ($students as $student) {
                $existing = ExamCard::withoutSchoolScope()
                    ->where('exam_event_id', $event->id)
                    ->where('student_id', $student->id)
                    ->first();

                if ($existing !== null) {
                    continue;
                }

                $seq++;
                $prefix = strtoupper($event->exam_type).'-'.now()->format('y');
                $participantNumber = $student->exam_number ?: sprintf('%s-%04d', $prefix, $seq);

                ExamCard::withoutSchoolScope()->create([
                    'school_id' => $event->school_id,
                    'exam_event_id' => $event->id,
                    'student_id' => $student->id,
                    'participant_number' => $participantNumber,
                    'room' => $defaultRoom,
                    'seat_number' => str_pad((string) $seq, 2, '0', STR_PAD_LEFT),
                    'issued_at' => now(),
                ]);
                $issued++;
            }
        });

        return $issued;
    }

    public function downloadCardPdf(ExamCard $card): Response
    {
        $card->loadMissing(['student.academicClass', 'examEvent.academicTerm', 'school', 'session', 'examRoom']);
        $school = $card->school;
        $event = $card->examEvent;
        $student = $card->student;

        $schedules = ExamSchedule::query()
            ->withoutSchoolScope()
            ->with(['subject', 'session'])
            ->where('exam_event_id', $event->id)
            ->where(function ($q) use ($student): void {
                $q->whereNull('class_id');
                if ($student->class_id) {
                    $q->orWhere('class_id', $student->class_id);
                }
            })
            ->where(function ($q) use ($student): void {
                $q->whereNull('level');
                if ($student->academicClass?->level) {
                    $q->orWhere('level', $student->academicClass->level);
                }
            })
            ->orderBy('exam_date')
            ->orderBy('start_time')
            ->get();

        $pdf = Pdf::loadView('school.exams.card-pdf', [
            'school' => $school,
            'event' => $event,
            'student' => $student,
            'card' => $card,
            'schedules' => $schedules,
            'logoDataUri' => $school->logoBase64DataUri(),
            'studentPhotoDataUri' => $student->photoBase64DataUri(),
        ])->setPaper('A4', 'portrait');

        $filename = 'kartu-ujian-'.str($student->nis)->slug().'-'.str($event->title)->slug().'.pdf';

        return $pdf->stream($filename);
    }

    public function downloadBulkCardsPdf(
        ExamEvent $event,
        ?int $classId = null,
        ?int $roomId = null,
        ?int $sessionId = null
    ): Response {
        $event->loadMissing(['academicTerm', 'school']);
        $school = $event->school;

        $query = ExamCard::withoutSchoolScope()
            ->with(['student.academicClass', 'session', 'examRoom'])
            ->where('school_id', $school->id)
            ->where('exam_event_id', $event->id);

        if ($classId !== null) {
            $query->whereHas('student', fn ($q) => $q->where('class_id', $classId));
        }
        if ($roomId !== null) {
            $query->where('exam_room_id', $roomId);
        }
        if ($sessionId !== null) {
            $query->where('exam_session_id', $sessionId);
        }

        $allSchedules = ExamSchedule::withoutSchoolScope()
            ->with(['subject', 'session'])
            ->where('school_id', $school->id)
            ->where('exam_event_id', $event->id)
            ->orderBy('exam_date')
            ->orderBy('start_time')
            ->get();

        $cards = $query
            ->orderBy('exam_session_id')
            ->orderBy('exam_room_id')
            ->orderBy('seat_number')
            ->orderBy('participant_number')
            ->get()
            ->map(function (ExamCard $card) use ($allSchedules): array {
                $student = $card->student;
                $studentSchedules = $allSchedules->filter(function (ExamSchedule $sch) use ($student, $card): bool {
                    $classMatch = $sch->class_id === null || (int) $sch->class_id === (int) ($student?->class_id ?? 0);
                    $levelMatch = $sch->level === null || $sch->level === '' || (string) $sch->level === (string) ($student?->academicClass?->level ?? '');
                    $sessionMatch = $sch->exam_session_id === null
                        || $card->exam_session_id === null
                        || (int) $sch->exam_session_id === (int) $card->exam_session_id;

                    return $classMatch && $levelMatch && $sessionMatch;
                })->values();

                return [
                    'card' => $card,
                    'photoDataUri' => $student?->photoBase64DataUri(),
                    'schedules' => $studentSchedules,
                ];
            });

        $pdf = Pdf::loadView('school.exams.cards-bulk-pdf', [
            'school' => $school,
            'event' => $event,
            'cards' => $cards,
            'logoDataUri' => $school->logoBase64DataUri(),
        ])->setPaper('A4', 'portrait');

        $filename = 'kartu-ujian-massal-'.str($event->title)->slug().'.pdf';

        return $pdf->stream($filename);
    }

    public function downloadAttendanceSheetPdf(
        ExamEvent $event,
        ExamRoom $room,
        ?ExamSession $session = null,
        ?string $examDate = null,
        ?Subject $subject = null
    ): Response {
        $event->loadMissing(['academicTerm', 'school']);
        $school = $event->school;
        $cards = $this->roomSessionCards($event, $room, $session);
        $proctors = $this->roomSessionProctors($event, $room, $session, $examDate);

        $pdf = Pdf::loadView('school.exams.attendance-sheet-pdf', [
            'school' => $school,
            'event' => $event,
            'room' => $room,
            'session' => $session,
            'examDate' => $examDate,
            'subject' => $subject,
            'cards' => $cards,
            'proctors' => $proctors,
            'logoDataUri' => $school->logoBase64DataUri(),
        ])->setPaper('A4', 'portrait');

        $filename = 'daftar-hadir-'.str($room->name)->slug().($session ? '-'.str($session->name)->slug() : '').'.pdf';

        return $pdf->stream($filename);
    }

    public function downloadDeskCardsPdf(
        ExamEvent $event,
        ExamRoom $room,
        ?ExamSession $session = null
    ): Response {
        $event->loadMissing(['academicTerm', 'school']);
        $school = $event->school;
        $cards = $this->roomSessionCards($event, $room, $session)->map(fn (ExamCard $card) => [
            'card' => $card,
            'photoDataUri' => $card->student?->photoBase64DataUri(),
        ]);

        $pdf = Pdf::loadView('school.exams.desk-cards-pdf', [
            'school' => $school,
            'event' => $event,
            'room' => $room,
            'session' => $session,
            'cards' => $cards,
            'logoDataUri' => $school->logoBase64DataUri(),
        ])->setPaper('A4', 'portrait');

        $filename = 'kartu-meja-'.str($room->name)->slug().($session ? '-'.str($session->name)->slug() : '').'.pdf';

        return $pdf->stream($filename);
    }

    public function downloadMinutesPdf(
        ExamEvent $event,
        ExamRoom $room,
        ?ExamSession $session = null,
        ?string $examDate = null,
        ?Subject $subject = null
    ): Response {
        $event->loadMissing(['academicTerm', 'school']);
        $school = $event->school;
        $cards = $this->roomSessionCards($event, $room, $session);
        $proctors = $this->roomSessionProctors($event, $room, $session, $examDate);

        $pdf = Pdf::loadView('school.exams.minutes-pdf', [
            'school' => $school,
            'event' => $event,
            'room' => $room,
            'session' => $session,
            'examDate' => $examDate,
            'subject' => $subject,
            'participantCount' => $cards->count(),
            'proctors' => $proctors,
            'logoDataUri' => $school->logoBase64DataUri(),
        ])->setPaper('A4', 'portrait');

        $filename = 'berita-acara-'.str($room->name)->slug().($session ? '-'.str($session->name)->slug() : '').'.pdf';

        return $pdf->stream($filename);
    }

    /**
     * @return Collection<int, ExamCard>
     */
    private function roomSessionCards(ExamEvent $event, ExamRoom $room, ?ExamSession $session): Collection
    {
        $query = ExamCard::withoutSchoolScope()
            ->with(['student.academicClass', 'session', 'examRoom'])
            ->where('school_id', $event->school_id)
            ->where('exam_event_id', $event->id)
            ->where('exam_room_id', $room->id);

        if ($session !== null) {
            $query->where('exam_session_id', $session->id);
        }

        return $query->orderBy('seat_number')->orderBy('participant_number')->get();
    }

    /**
     * @return Collection<int, ExamProctorAssignment>
     */
    private function roomSessionProctors(ExamEvent $event, ExamRoom $room, ?ExamSession $session, ?string $examDate): Collection
    {
        $query = ExamProctorAssignment::withoutSchoolScope()
            ->with(['teacher', 'session'])
            ->where('school_id', $event->school_id)
            ->where('exam_event_id', $event->id)
            ->where('exam_room_id', $room->id);

        if ($session !== null) {
            $query->where('exam_session_id', $session->id);
        }
        if (! empty($examDate)) {
            $query->whereDate('exam_date', $examDate);
        }

        return $query->orderBy('role')->get();
    }
}
