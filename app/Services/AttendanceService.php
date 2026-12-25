<?php

namespace App\Services;

use App\Models\AcademicClass;
use App\Models\Attendance;
use App\Models\School;
use App\Models\Student;
use App\Models\Teacher;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    public function __construct(
        private readonly AcademicCalendarService $calendarService
    ) {
    }
    /**
     * @param  array<int|string, array{status?:string, notes?:string|null}>  $entries
     */
    public function saveStudentBatch(
        School $school,
        int $classId,
        string $date,
        array $entries,
        ?int $recordedBy = null
    ): int {
        $validClass = AcademicClass::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->where('id', $classId)
            ->exists();

        if (! $validClass) {
            throw new DomainException('Rombel tidak ditemukan pada sekolah ini.');
        }

        $validStudentIds = Student::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->whereIn('id', array_map('intval', array_keys($entries)))
            ->pluck('id')
            ->all();
        $allowedLookup = array_flip($validStudentIds);
        $allowedStatuses = array_keys(Attendance::statusOptions(false));
        $activeTermId = $school->activeTerm()?->id;

        $saved = 0;

        DB::transaction(function () use (
            $school,
            $classId,
            $date,
            $entries,
            $allowedLookup,
            $allowedStatuses,
            $recordedBy,
            $activeTermId,
            &$saved
        ): void {
            foreach ($entries as $rawStudentId => $row) {
                $studentId = (int) $rawStudentId;
                if (! isset($allowedLookup[$studentId])) {
                    continue;
                }

                $status = (string) ($row['status'] ?? Attendance::STATUS_PRESENT);
                if (! in_array($status, $allowedStatuses, true)) {
                    $status = Attendance::STATUS_PRESENT;
                }

                Attendance::withoutSchoolScope()->updateOrCreate(
                    [
                        'school_id' => $school->id,
                        'attendance_date' => $date,
                        'target_type' => Attendance::TARGET_STUDENT,
                        'student_id' => $studentId,
                    ],
                    [
                        'academic_term_id' => $activeTermId,
                        'class_id' => $classId,
                        'teacher_id' => null,
                        'status' => $status,
                        'notes' => isset($row['notes']) && trim((string) $row['notes']) !== ''
                            ? trim((string) $row['notes'])
                            : null,
                        'recorded_by' => $recordedBy,
                    ]
                );

                $saved++;
            }
        });

        return $saved;
    }

    /**
     * @param  array<int|string, array{status?:string, notes?:string|null}>  $entries
     */
    public function saveTeacherBatch(
        School $school,
        string $date,
        array $entries,
        ?int $recordedBy = null
    ): int {
        $validTeacherIds = Teacher::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->whereIn('id', array_map('intval', array_keys($entries)))
            ->pluck('id')
            ->all();
        $allowedLookup = array_flip($validTeacherIds);
        $allowedStatuses = array_keys(Attendance::statusOptions(true));
        $activeTermId = $school->activeTerm()?->id;

        $saved = 0;

        DB::transaction(function () use (
            $school,
            $date,
            $entries,
            $allowedLookup,
            $allowedStatuses,
            $recordedBy,
            $activeTermId,
            &$saved
        ): void {
            foreach ($entries as $rawTeacherId => $row) {
                $teacherId = (int) $rawTeacherId;
                if (! isset($allowedLookup[$teacherId])) {
                    continue;
                }

                $status = (string) ($row['status'] ?? Attendance::STATUS_PRESENT);
                if (! in_array($status, $allowedStatuses, true)) {
                    $status = Attendance::STATUS_PRESENT;
                }

                Attendance::withoutSchoolScope()->updateOrCreate(
                    [
                        'school_id' => $school->id,
                        'attendance_date' => $date,
                        'target_type' => Attendance::TARGET_TEACHER,
                        'teacher_id' => $teacherId,
                    ],
                    [
                        'academic_term_id' => $activeTermId,
                        'student_id' => null,
                        'class_id' => null,
                        'status' => $status,
                        'notes' => isset($row['notes']) && trim((string) $row['notes']) !== ''
                            ? trim((string) $row['notes'])
                            : null,
                        'recorded_by' => $recordedBy,
                    ]
                );

                $saved++;
            }
        });

        return $saved;
    }

    /**
     * @return array{
     *     rows: array<int, array{name:string, meta:string, present:int, late:int, sick:int, permission:int, absent:int, total:int, rate:float}>,
     *     chart: array{present:int, late:int, sick:int, permission:int, absent:int}
     * }
     */
    public function recap(
        School $school,
        string $targetType,
        int $year,
        ?int $month = null,
        ?int $semester = null,
        ?int $classId = null
    ): array {
        $year = max(2020, min(2035, $year));
        if ($month !== null) {
            $month = max(1, min(12, $month));
        }

        $periodStart = $month !== null
            ? Carbon::create($year, $month, 1)->startOfMonth()
            : ($semester === 1 ? Carbon::create($year, 7, 1) : Carbon::create($year, 1, 1));
        $periodEnd = $month !== null
            ? Carbon::create($year, $month, 1)->endOfMonth()
            : ($semester === 1 ? Carbon::create($year, 12, 31) : Carbon::create($year, 6, 30));

        $entityColumn = $targetType === Attendance::TARGET_TEACHER ? 'teacher_id' : 'student_id';

        // Index-friendly range scan + SQL GROUP BY aggregation (zero Eloquent hydration overhead)
        $aggQuery = DB::table('attendances')
            ->select($entityColumn.' as entity_id', 'status', DB::raw('COUNT(*) as cnt'))
            ->where('school_id', $school->id)
            ->where('target_type', $targetType)
            ->whereBetween('attendance_date', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->whereNotNull($entityColumn)
            ->groupBy($entityColumn, 'status');

        if ($targetType === Attendance::TARGET_STUDENT && $classId !== null) {
            $aggQuery->where('class_id', $classId);
        }

        $aggregated = $aggQuery->get();

        $chart = [
            'present' => 0,
            'late' => 0,
            'duty' => 0,
            'sick' => 0,
            'permission' => 0,
            'absent' => 0,
        ];

        $effectiveDaysCount = count($this->calendarService->effectiveDatesBetween($school, $periodStart, $periodEnd, $targetType));

        $grouped = [];
        if ($targetType === Attendance::TARGET_TEACHER) {
            $teachers = Teacher::withoutSchoolScope()
                ->where('school_id', $school->id)
                ->where('status', 'active')
                ->orderBy('full_name')
                ->get(['id', 'full_name', 'position']);

            foreach ($teachers as $teacher) {
                $grouped[$teacher->id] = [
                    'name' => $teacher->full_name,
                    'meta' => $teacher->position,
                    'present' => 0,
                    'late' => 0,
                    'duty' => 0,
                    'sick' => 0,
                    'permission' => 0,
                    'absent' => 0,
                    'total' => 0,
                    'rate' => 0.0,
                ];
            }
        } else {
            $studentsQuery = Student::withoutSchoolScope()
                ->with('academicClass:id,name')
                ->where('school_id', $school->id)
                ->where('status', 'active')
                ->orderBy('full_name');

            if ($classId !== null) {
                $studentsQuery->where('class_id', $classId);
            }

            foreach ($studentsQuery->get(['id', 'full_name', 'nis', 'class_id']) as $student) {
                $grouped[$student->id] = [
                    'name' => $student->full_name,
                    'meta' => $student->nis.' · '.($student->academicClass?->name ?? 'Tanpa rombel'),
                    'present' => 0,
                    'late' => 0,
                    'duty' => 0,
                    'sick' => 0,
                    'permission' => 0,
                    'absent' => 0,
                    'total' => 0,
                    'rate' => 0.0,
                ];
            }
        }

        foreach ($aggregated as $row) {
            $id = (int) $row->entity_id;
            $status = (string) $row->status;
            $cnt = (int) $row->cnt;
            if (! isset($grouped[$id]) || ! isset($grouped[$id][$status])) {
                continue;
            }
            $grouped[$id][$status] += $cnt;
            $grouped[$id]['total'] += $cnt;
            $chart[$status] += $cnt;
        }

        foreach ($grouped as &$item) {
            if ($item['total'] > 0) {
                $item['rate'] = round((($item['present'] + $item['late'] + $item['duty']) / $item['total']) * 100, 1);
            }
        }

        return [
            'rows' => array_values($grouped),
            'chart' => $chart,
            'effective_days' => $effectiveDaysCount,
        ];
    }

    /**
     * @return array{
     *     recurring: array<int, array{name:string, meta:string, late:int, absent:int, total_issues:int}>,
     *     by_class: array<int, array{label:string, rate:float, total:int}>
     * }
     */
    public function analytics(
        School $school,
        int $year,
        ?int $month = null,
        ?int $unitId = null
    ): array {
        $classesQuery = AcademicClass::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->orderBy('level')
            ->orderBy('name');

        if ($unitId !== null) {
            $classesQuery->where('unit_id', $unitId);
        }

        $classes = $classesQuery->get()->keyBy('id');

        $studentsQuery = Student::withoutSchoolScope()
            ->with('academicClass')
            ->where('school_id', $school->id)
            ->where('status', 'active');

        if ($unitId !== null) {
            $studentsQuery->where('unit_id', $unitId);
        }

        $students = $studentsQuery->get()->keyBy('id');

        $recordsQuery = Attendance::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->where('target_type', Attendance::TARGET_STUDENT)
            ->whereYear('attendance_date', $year);

        if ($month !== null) {
            $recordsQuery->whereMonth('attendance_date', $month);
        }

        if ($unitId !== null) {
            $recordsQuery->whereIn('student_id', $students->keys());
        }

        $records = $recordsQuery->get();

        $issueMap = [];
        $classStats = [];
        foreach ($classes as $cid => $cls) {
            $classStats[$cid] = ['label' => $cls->name, 'present_or_late' => 0, 'total' => 0];
        }

        foreach ($records as $rec) {
            $sid = $rec->student_id;
            if ($sid !== null && isset($students[$sid])) {
                if (in_array($rec->status, [Attendance::STATUS_LATE, Attendance::STATUS_ABSENT], true)) {
                    if (! isset($issueMap[$sid])) {
                        $st = $students[$sid];
                        $issueMap[$sid] = [
                            'name' => $st->full_name,
                            'meta' => $st->nis.' · '.($st->academicClass?->name ?? 'Tanpa rombel'),
                            'late' => 0,
                            'absent' => 0,
                            'total_issues' => 0,
                        ];
                    }
                    if ($rec->status === Attendance::STATUS_LATE) {
                        $issueMap[$sid]['late']++;
                    } else {
                        $issueMap[$sid]['absent']++;
                    }
                    $issueMap[$sid]['total_issues']++;
                }
            }

            $cid = $rec->class_id;
            if ($cid !== null && isset($classStats[$cid])) {
                $classStats[$cid]['total']++;
                if (in_array($rec->status, [Attendance::STATUS_PRESENT, Attendance::STATUS_LATE], true)) {
                    $classStats[$cid]['present_or_late']++;
                }
            }
        }

        usort($issueMap, fn ($a, $b) => $b['total_issues'] <=> $a['total_issues']);

        $byClass = [];
        foreach ($classStats as $cs) {
            $byClass[] = [
                'label' => $cs['label'],
                'total' => $cs['total'],
                'rate' => $cs['total'] > 0 ? round(($cs['present_or_late'] / $cs['total']) * 100, 1) : 0.0,
            ];
        }

        return [
            'recurring' => array_values($issueMap),
            'by_class' => $byClass,
        ];
    }
}
