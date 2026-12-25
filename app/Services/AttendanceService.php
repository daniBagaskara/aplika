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
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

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
                ->get(['id', 'nip_or_nuptk', 'full_name', 'position']);

            foreach ($teachers as $teacher) {
                $grouped[$teacher->id] = [
                    'id' => $teacher->id,
                    'identifier' => $teacher->nip_or_nuptk ?: '-',
                    'name' => $teacher->full_name,
                    'group' => $teacher->position,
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
                $clsName = $student->academicClass?->name ?? 'Tanpa rombel';
                $grouped[$student->id] = [
                    'id' => $student->id,
                    'identifier' => $student->nis,
                    'name' => $student->full_name,
                    'group' => $clsName,
                    'meta' => $student->nis.' · '.$clsName,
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

        $rateSum = 0.0;
        $rateCount = 0;
        foreach ($grouped as &$item) {
            if ($item['total'] > 0) {
                $item['rate'] = round((($item['present'] + $item['late'] + $item['duty']) / $item['total']) * 100, 1);
                $rateSum += $item['rate'];
                $rateCount++;
            }
        }

        return [
            'rows' => array_values($grouped),
            'chart' => $chart,
            'effective_days' => $effectiveDaysCount,
            'avg_rate' => $rateCount > 0 ? round($rateSum / $rateCount, 1) : 0.0,
            'total_records' => array_sum($chart),
        ];
    }

    /**
     * Builds a day-by-day attendance matrix (1..31) for a specific month.
     *
     * @return array{
     *     days: array<int, array{day:int, date:string, weekday:string, is_day_off:bool, label:?string}>,
     *     rows: array<int, array{id:int, identifier:string, name:string, group:string, cells:array<int, array{code:string, title:string}>, present:int, late:int, duty:int, sick:int, permission:int, absent:int, total:int, rate:float}>
     * }
     */
    public function dailyMatrix(
        School $school,
        string $targetType,
        int $year,
        int $month,
        ?int $classId = null
    ): array {
        $year = max(2020, min(2035, $year));
        $month = max(1, min(12, $month));
        $periodStart = Carbon::create($year, $month, 1)->startOfMonth();
        $periodEnd = $periodStart->copy()->endOfMonth();
        $daysInMonth = $periodStart->daysInMonth;

        $effectiveSet = array_flip($this->calendarService->effectiveDatesBetween($school, $periodStart, $periodEnd, $targetType));
        $weekdayShorts = [1 => 'Sn', 2 => 'Sl', 3 => 'Rb', 4 => 'Km', 5 => 'Jm', 6 => 'Sb', 7 => 'Mg'];

        $days = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $dateObj = Carbon::create($year, $month, $d);
            $dateStr = $dateObj->toDateString();
            $isDayOff = ! isset($effectiveSet[$dateStr]);
            $days[$d] = [
                'day' => $d,
                'date' => $dateStr,
                'weekday' => $weekdayShorts[(int) $dateObj->dayOfWeekIso] ?? '',
                'is_day_off' => $isDayOff,
                'label' => $isDayOff ? 'Libur' : null,
            ];
        }

        $entityColumn = $targetType === Attendance::TARGET_TEACHER ? 'teacher_id' : 'student_id';
        $records = DB::table('attendances')
            ->select($entityColumn.' as entity_id', 'attendance_date', 'status', 'check_in_at', 'check_out_at')
            ->where('school_id', $school->id)
            ->where('target_type', $targetType)
            ->whereBetween('attendance_date', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->whereNotNull($entityColumn)
            ->when($targetType === Attendance::TARGET_STUDENT && $classId !== null, fn ($q) => $q->where('class_id', $classId))
            ->get();

        $recordMap = [];
        foreach ($records as $rec) {
            $dayNum = (int) substr((string) $rec->attendance_date, 8, 2);
            $recordMap[(int) $rec->entity_id][$dayNum] = $rec;
        }

        $statusCodeMap = [
            Attendance::STATUS_PRESENT => 'H',
            Attendance::STATUS_LATE => 'T',
            Attendance::STATUS_DUTY => 'D',
            Attendance::STATUS_SICK => 'S',
            Attendance::STATUS_PERMISSION => 'I',
            Attendance::STATUS_ABSENT => 'A',
        ];
        $statusLabels = Attendance::statusOptions(true);

        $entities = [];
        if ($targetType === Attendance::TARGET_TEACHER) {
            foreach (Teacher::withoutSchoolScope()->where('school_id', $school->id)->where('status', 'active')->orderBy('full_name')->get(['id', 'nip_or_nuptk', 'full_name', 'position']) as $t) {
                $entities[] = ['id' => $t->id, 'identifier' => $t->nip_or_nuptk ?: '-', 'name' => $t->full_name, 'group' => $t->position];
            }
        } else {
            $sq = Student::withoutSchoolScope()->with('academicClass:id,name')->where('school_id', $school->id)->where('status', 'active')->orderBy('full_name');
            if ($classId !== null) {
                $sq->where('class_id', $classId);
            }
            foreach ($sq->get(['id', 'nis', 'full_name', 'class_id']) as $s) {
                $entities[] = ['id' => $s->id, 'identifier' => $s->nis, 'name' => $s->full_name, 'group' => $s->academicClass?->name ?? 'Tanpa rombel'];
            }
        }

        $rows = [];
        foreach ($entities as $ent) {
            $counts = ['present' => 0, 'late' => 0, 'duty' => 0, 'sick' => 0, 'permission' => 0, 'absent' => 0, 'total' => 0];
            $cells = [];
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $rec = $recordMap[$ent['id']][$d] ?? null;
                if ($rec !== null) {
                    $st = (string) $rec->status;
                    $code = $statusCodeMap[$st] ?? '?';
                    if (isset($counts[$st])) {
                        $counts[$st]++;
                        $counts['total']++;
                    }
                    $inTime = $rec->check_in_at ? substr((string) $rec->check_in_at, 11, 5) : null;
                    $outTime = $rec->check_out_at ? substr((string) $rec->check_out_at, 11, 5) : null;
                    $title = ($statusLabels[$st] ?? $st)
                        .($inTime ? " · Masuk {$inTime}" : '')
                        .($outTime ? " · Pulang {$outTime}" : '');
                    $cells[$d] = ['code' => $code, 'title' => $title];
                } elseif ($days[$d]['is_day_off']) {
                    $cells[$d] = ['code' => 'L', 'title' => 'Hari Libur'];
                } else {
                    $cells[$d] = ['code' => '', 'title' => 'Belum tercatat'];
                }
            }

            $rate = $counts['total'] > 0
                ? round((($counts['present'] + $counts['late'] + $counts['duty']) / $counts['total']) * 100, 1)
                : 0.0;

            $rows[] = [
                ...$ent,
                'cells' => $cells,
                ...$counts,
                'rate' => $rate,
            ];
        }

        return [
            'days' => $days,
            'rows' => $rows,
        ];
    }

    public function exportRecapSpreadsheet(
        School $school,
        string $targetType,
        int $year,
        ?int $month = null,
        ?int $semester = null,
        ?int $classId = null,
        string $format = 'xlsx'
    ): BinaryFileResponse {
        $format = strtolower($format) === 'csv' ? 'csv' : 'xlsx';
        $isTeacher = $targetType === Attendance::TARGET_TEACHER;
        $recap = $this->recap($school, $targetType, $year, $month, $semester, $classId);

        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $periodLabel = $month !== null
            ? ($monthNames[$month] ?? "Bulan {$month}")." {$year}"
            : 'Semester '.($semester === 2 ? 'Genap' : 'Ganjil')." {$year}";

        $classLabel = '';
        if (! $isTeacher && $classId !== null) {
            $cls = AcademicClass::withoutSchoolScope()->where('school_id', $school->id)->find($classId);
            $classLabel = $cls ? '-'.Str::slug($cls->name) : '';
        }

        $targetSlug = $isTeacher ? 'guru' : 'siswa';
        $periodSlug = $month !== null ? sprintf('%04d-%02d', $year, $month) : sprintf('%04d-sem%d', $year, $semester ?: 1);
        $filename = "rekap-absensi-{$targetSlug}{$classLabel}-{$periodSlug}.{$format}";

        $tempDir = storage_path('app/tmp-exports');
        if (! is_dir($tempDir)) {
            @mkdir($tempDir, 0755, true);
        }
        $tempPath = $tempDir.DIRECTORY_SEPARATOR.'att-'.Str::uuid().'.'.$format;

        $writer = $format === 'csv' ? new CsvWriter() : new XlsxWriter();
        $writer->openToFile($tempPath);

        if ($writer instanceof XlsxWriter) {
            $writer->getCurrentSheet()->setName('Rekap Ringkasan');
        }

        // Metadata header block
        $writer->addRow(Row::fromValues(['REKAP KEHADIRAN '.strtoupper($isTeacher ? 'GURU & STAF' : 'SISWA')]));
        $writer->addRow(Row::fromValues(['Sekolah', $this->safeCell($school->name), 'Periode', $periodLabel]));
        $writer->addRow(Row::fromValues(['Hari Efektif', $recap['effective_days'], 'Rata-rata Kehadiran', $recap['avg_rate'].'%']));
        $writer->addRow(Row::fromValues([]));

        $headers = $isTeacher
            ? ['No', 'NIP / NUPTK', 'Nama Lengkap', 'Jabatan', 'Hadir', 'Terlambat', 'Dinas', 'Sakit', 'Izin', 'Alpa', 'Total Tercatat', 'Hari Efektif', 'Kehadiran (%)']
            : ['No', 'NIS', 'Nama Lengkap', 'Kelas / Rombel', 'Hadir', 'Terlambat', 'Sakit', 'Izin', 'Alpa', 'Total Tercatat', 'Hari Efektif', 'Kehadiran (%)'];

        $writer->addRow(Row::fromValues($headers));

        $no = 1;
        foreach ($recap['rows'] as $row) {
            $values = $isTeacher
                ? [
                    $no++,
                    $this->safeCell($row['identifier']),
                    $this->safeCell($row['name']),
                    $this->safeCell($row['group']),
                    $row['present'],
                    $row['late'],
                    $row['duty'],
                    $row['sick'],
                    $row['permission'],
                    $row['absent'],
                    $row['total'],
                    $recap['effective_days'],
                    $row['total'] > 0 ? $row['rate'] : 0,
                ]
                : [
                    $no++,
                    $this->safeCell($row['identifier']),
                    $this->safeCell($row['name']),
                    $this->safeCell($row['group']),
                    $row['present'],
                    $row['late'],
                    $row['sick'],
                    $row['permission'],
                    $row['absent'],
                    $row['total'],
                    $recap['effective_days'],
                    $row['total'] > 0 ? $row['rate'] : 0,
                ];
            $writer->addRow(Row::fromValues($values));
        }

        // Total summary row
        $totalRow = $isTeacher
            ? [
                '', '', 'TOTAL KESELURUHAN', '',
                $recap['chart']['present'],
                $recap['chart']['late'],
                $recap['chart']['duty'],
                $recap['chart']['sick'],
                $recap['chart']['permission'],
                $recap['chart']['absent'],
                $recap['total_records'],
                $recap['effective_days'],
                $recap['avg_rate'],
            ]
            : [
                '', '', 'TOTAL KESELURUHAN', '',
                $recap['chart']['present'],
                $recap['chart']['late'],
                $recap['chart']['sick'],
                $recap['chart']['permission'],
                $recap['chart']['absent'],
                $recap['total_records'],
                $recap['effective_days'],
                $recap['avg_rate'],
            ];
        $writer->addRow(Row::fromValues($totalRow));

        // Sheet 2: Daily Matrix (1..31) for XLSX monthly exports
        if ($writer instanceof XlsxWriter && $month !== null) {
            $matrix = $this->dailyMatrix($school, $targetType, $year, $month, $classId);
            $sheet2 = $writer->addNewSheetAndMakeItCurrent();
            $sheet2->setName('Matriks Harian');

            $writer->addRow(Row::fromValues(['MATRIKS ABSENSI HARIAN — '.strtoupper($periodLabel)]));
            $writer->addRow(Row::fromValues(['Keterangan: H = Hadir, T = Terlambat, D = Dinas, S = Sakit, I = Izin, A = Alpa, L = Libur']));
            $writer->addRow(Row::fromValues([]));

            $mHeaders = ['No', $isTeacher ? 'NIP/NUPTK' : 'NIS', 'Nama Lengkap', $isTeacher ? 'Jabatan' : 'Kelas'];
            foreach ($matrix['days'] as $dayInfo) {
                $mHeaders[] = $dayInfo['day'].' ('.$dayInfo['weekday'].')';
            }
            $mHeaders[] = 'H';
            $mHeaders[] = 'T';
            if ($isTeacher) {
                $mHeaders[] = 'D';
            }
            $mHeaders[] = 'S';
            $mHeaders[] = 'I';
            $mHeaders[] = 'A';
            $mHeaders[] = '%';
            $writer->addRow(Row::fromValues($mHeaders));

            $mNo = 1;
            foreach ($matrix['rows'] as $mRow) {
                $vals = [
                    $mNo++,
                    $this->safeCell($mRow['identifier']),
                    $this->safeCell($mRow['name']),
                    $this->safeCell($mRow['group']),
                ];
                foreach ($matrix['days'] as $dNum => $_) {
                    $vals[] = $mRow['cells'][$dNum]['code'] ?? '';
                }
                $vals[] = $mRow['present'];
                $vals[] = $mRow['late'];
                if ($isTeacher) {
                    $vals[] = $mRow['duty'];
                }
                $vals[] = $mRow['sick'];
                $vals[] = $mRow['permission'];
                $vals[] = $mRow['absent'];
                $vals[] = $mRow['total'] > 0 ? $mRow['rate'] : 0;
                $writer->addRow(Row::fromValues($vals));
            }
        }

        $writer->close();

        return response()->download($tempPath, $filename)->deleteFileAfterSend(true);
    }

    private function safeCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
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
