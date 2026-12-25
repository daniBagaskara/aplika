<?php

namespace App\Services;

use App\Models\ExamCard;
use App\Models\ExamEvent;
use App\Models\ExamProctorAssignment;
use App\Models\ExamRoom;
use App\Models\ExamSession;
use App\Models\Student;
use App\Models\Teacher;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ExamDistributionService
{
    /**
     * Automatically distributes students into rooms, sessions, and seats.
     *
     * @param  Collection<int, Student>  $students
     * @return array{assigned:int, created:int, updated:int, total_capacity:int}
     */
    public function autoDistribute(
        ExamEvent $event,
        Collection $students,
        string $strategy = 'interleaved',
        bool $overwriteExisting = true
    ): array {
        if ($students->isEmpty()) {
            throw new DomainException('Tidak ada siswa aktif yang sesuai filter untuk didistribusikan.');
        }

        $rooms = ExamRoom::withoutSchoolScope()
            ->where('school_id', $event->school_id)
            ->where('exam_event_id', $event->id)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        if ($rooms->isEmpty()) {
            throw new DomainException('Tambahkan minimal satu ruang ujian beserta kapasitasnya terlebih dahulu.');
        }

        $sessions = ExamSession::withoutSchoolScope()
            ->where('school_id', $event->school_id)
            ->where('exam_event_id', $event->id)
            ->orderBy('sort_order')
            ->orderBy('start_time')
            ->get();

        // Build ordered slots: [session (or null), room, seat_number]
        $sessionSlots = $sessions->isNotEmpty() ? $sessions : collect([null]);
        $slots = [];
        foreach ($sessionSlots as $session) {
            foreach ($rooms as $room) {
                $cap = max(1, (int) $room->capacity);
                for ($seat = 1; $seat <= $cap; $seat++) {
                    $slots[] = [
                        'session' => $session,
                        'room' => $room,
                        'seat' => str_pad((string) $seat, 2, '0', STR_PAD_LEFT),
                    ];
                }
            }
        }

        $totalCapacity = count($slots);
        if (! $overwriteExisting) {
            $alreadyPlacedIds = ExamCard::withoutSchoolScope()
                ->where('school_id', $event->school_id)
                ->where('exam_event_id', $event->id)
                ->whereNotNull('exam_room_id')
                ->pluck('student_id')
                ->all();
            $students = $students->reject(fn (Student $s) => in_array($s->id, $alreadyPlacedIds, true))->values();
        }

        if ($students->isEmpty()) {
            return [
                'assigned' => 0,
                'created' => 0,
                'updated' => 0,
                'total_capacity' => $totalCapacity,
            ];
        }

        if ($students->count() > $totalCapacity) {
            throw new DomainException(
                "Kapasitas ruang & sesi tidak mencukupi: tersedia {$totalCapacity} kursi, sedangkan siswa yang akan dibagi berjumlah {$students->count()} orang. Tambahkan ruang, perbesar kapasitas, atau tambah sesi."
            );
        }

        $ordered = $strategy === 'sequential'
            ? $students->sortBy(fn (Student $s) => sprintf('%s|%s', $s->academicClass?->name ?? 'ZZZ', $s->full_name))->values()
            : $this->interleaveByClass($students);

        $created = 0;
        $updated = 0;

        DB::transaction(function () use ($event, $ordered, $slots, $overwriteExisting, &$created, &$updated): void {
            $seq = (int) ExamCard::withoutSchoolScope()
                ->where('school_id', $event->school_id)
                ->where('exam_event_id', $event->id)
                ->count();

            $prefix = strtoupper($event->exam_type).'-'.now()->format('y');

            foreach ($ordered as $idx => $student) {
                $slot = $slots[$idx];
                /** @var ExamSession|null $session */
                $session = $slot['session'];
                /** @var ExamRoom $room */
                $room = $slot['room'];
                $seatNumber = $slot['seat'];

                $existing = ExamCard::withoutSchoolScope()
                    ->where('school_id', $event->school_id)
                    ->where('exam_event_id', $event->id)
                    ->where('student_id', $student->id)
                    ->first();

                if ($existing !== null) {
                    if (! $overwriteExisting && $existing->exam_room_id !== null) {
                        continue;
                    }
                    $existing->update([
                        'exam_session_id' => $session?->id,
                        'exam_room_id' => $room->id,
                        'room' => $room->name,
                        'seat_number' => $seatNumber,
                        'issued_at' => $existing->issued_at ?? now(),
                    ]);
                    $updated++;

                    continue;
                }

                $seq++;
                $participantNumber = $student->exam_number ?: sprintf('%s-%04d', $prefix, $seq);

                ExamCard::withoutSchoolScope()->create([
                    'school_id' => $event->school_id,
                    'exam_event_id' => $event->id,
                    'student_id' => $student->id,
                    'exam_session_id' => $session?->id,
                    'exam_room_id' => $room->id,
                    'participant_number' => $participantNumber,
                    'room' => $room->name,
                    'seat_number' => $seatNumber,
                    'issued_at' => now(),
                ]);
                $created++;
            }
        });

        return [
            'assigned' => $created + $updated,
            'created' => $created,
            'updated' => $updated,
            'total_capacity' => $totalCapacity,
        ];
    }

    public function assignProctor(
        ExamEvent $event,
        int $sessionId,
        int $roomId,
        int $teacherId,
        string $examDate,
        string $role = ExamProctorAssignment::ROLE_PRIMARY,
        ?string $notes = null
    ): ExamProctorAssignment {
        $conflict = ExamProctorAssignment::withoutSchoolScope()
            ->with('room')
            ->where('school_id', $event->school_id)
            ->where('exam_event_id', $event->id)
            ->whereDate('exam_date', $examDate)
            ->where('exam_session_id', $sessionId)
            ->where('teacher_id', $teacherId)
            ->first();

        if ($conflict !== null) {
            $teacherName = Teacher::withoutSchoolScope()->where('id', $teacherId)->value('full_name') ?? 'Guru tersebut';
            $roomName = $conflict->room?->name ?? 'ruang lain';
            throw new DomainException("{$teacherName} sudah ditugaskan mengawasi {$roomName} pada tanggal dan sesi yang sama.");
        }

        return ExamProctorAssignment::withoutSchoolScope()->create([
            'school_id' => $event->school_id,
            'exam_event_id' => $event->id,
            'exam_session_id' => $sessionId,
            'exam_room_id' => $roomId,
            'teacher_id' => $teacherId,
            'exam_date' => $examDate,
            'role' => $role,
            'notes' => $notes,
        ]);
    }

    /**
     * @param  Collection<int, Student>  $students
     * @return Collection<int, Student>
     */
    private function interleaveByClass(Collection $students): Collection
    {
        $groups = $students
            ->sortBy(fn (Student $s) => $s->full_name)
            ->groupBy(fn (Student $s) => $s->academicClass?->name ?? 'Tanpa Kelas')
            ->sortKeys()
            ->map(fn (Collection $g) => $g->values())
            ->values();

        $result = collect();
        $round = 0;
        $hasMore = true;

        while ($hasMore) {
            $hasMore = false;
            foreach ($groups as $group) {
                if (isset($group[$round])) {
                    $result->push($group[$round]);
                    $hasMore = true;
                }
            }
            $round++;
        }

        return $result;
    }
}
