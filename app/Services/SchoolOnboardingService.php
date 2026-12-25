<?php

namespace App\Services;

use App\Models\AcademicClass;
use App\Models\AcademicTerm;
use App\Models\Attendance;
use App\Models\ClassCategory;
use App\Models\ClassSchedule;
use App\Models\FeeType;
use App\Models\ReportTemplate;
use App\Models\School;
use App\Models\SchoolHoliday;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Support\Facades\DB;

class SchoolOnboardingService
{
    /**
     * Computes live setup readiness checklist (0-100%) for a school.
     *
     * @return array{
     *     completed:int,
     *     total:int,
     *     percent:int,
     *     is_complete:bool,
     *     steps:array<int, array{key:string, title:string, description:string, done:bool, count_label:string, url:string, cta:string, supports_quick_setup:bool}>
     * }
     */
    public function progress(School $school): array
    {
        $termsCount = AcademicTerm::withoutSchoolScope()->where('school_id', $school->id)->count();
        $holidaysCount = SchoolHoliday::withoutSchoolScope()->where('school_id', $school->id)->count();
        $classesCount = AcademicClass::withoutSchoolScope()->where('school_id', $school->id)->count();
        $subjectsCount = Subject::withoutSchoolScope()->where('school_id', $school->id)->count();
        $teachersCount = Teacher::withoutSchoolScope()->where('school_id', $school->id)->where('status', 'active')->count();
        $studentsCount = Student::withoutSchoolScope()->where('school_id', $school->id)->where('status', 'active')->count();
        $feeTypesCount = FeeType::withoutSchoolScope()->where('school_id', $school->id)->count();
        $schedulesCount = ClassSchedule::withoutSchoolScope()->where('school_id', $school->id)->count();
        $attendanceCount = Attendance::withoutSchoolScope()->where('school_id', $school->id)->count();

        $profileDone = filled($school->address) && (filled($school->phone) || filled($school->logo_path));
        $termDone = $termsCount > 0 && $holidaysCount > 0;
        $academicDone = $classesCount > 0 && $subjectsCount > 0;
        $teacherDone = $teachersCount > 0;
        $studentDone = $studentsCount > 0;
        $operationalDone = $feeTypesCount > 0 || $schedulesCount > 0 || $attendanceCount > 0;

        $steps = [
            [
                'key' => 'profile',
                'title' => '1. Profil, Logo & Jam Sekolah',
                'description' => 'Lengkapi alamat, telepon/logo kop surat, serta jam masuk & pulang absensi.',
                'done' => $profileDone,
                'count_label' => $profileDone ? 'Lengkap' : 'Perlu dilengkapi',
                'url' => route('school.settings.edit'),
                'cta' => 'Atur Profil',
                'supports_quick_setup' => false,
            ],
            [
                'key' => 'term_calendar',
                'title' => '2. Tahun Ajaran, Semester & Kalender',
                'description' => 'Aktifkan semester berjalan dan isi hari libur nasional agar hari efektif absensi akurat.',
                'done' => $termDone,
                'count_label' => "{$termsCount} semester · {$holidaysCount} agenda libur",
                'url' => route('school.setup.index'),
                'cta' => 'Setup 1-Klik',
                'supports_quick_setup' => true,
            ],
            [
                'key' => 'classes_subjects',
                'title' => '3. Kelas / Rombel & Mata Pelajaran',
                'description' => 'Buat rombel (mis. 7A–9C) dan daftar mata pelajaran sesuai jenjang sekolah.',
                'done' => $academicDone,
                'count_label' => "{$classesCount} kelas · {$subjectsCount} mapel",
                'url' => route('school.setup.index'),
                'cta' => 'Generate Otomatis',
                'supports_quick_setup' => true,
            ],
            [
                'key' => 'teachers',
                'title' => '4. Data Guru & Akun Login',
                'description' => 'Tambahkan data guru/staf lalu tautkan akun login agar Dashboard Guru & QR aktif.',
                'done' => $teacherDone,
                'count_label' => "{$teachersCount} guru aktif",
                'url' => route('school.teachers.index'),
                'cta' => 'Kelola Guru',
                'supports_quick_setup' => false,
            ],
            [
                'key' => 'students',
                'title' => '5. Data Siswa (Bisa Impor Excel)',
                'description' => 'Masukkan siswa lewat Impor Excel massal lalu generate akun portal siswa.',
                'done' => $studentDone,
                'count_label' => "{$studentsCount} siswa aktif",
                'url' => route('school.students.import.form'),
                'cta' => 'Impor Siswa',
                'supports_quick_setup' => false,
            ],
            [
                'key' => 'operational',
                'title' => '6. Siap Operasional (SPP / Jadwal / QR)',
                'description' => 'Tambahkan jenis tagihan SPP, jadwal pelajaran, atau mulai scan QR absensi.',
                'done' => $operationalDone,
                'count_label' => "{$feeTypesCount} biaya · {$schedulesCount} sesi jadwal",
                'url' => route('school.attendance.scanner'),
                'cta' => 'Buka Scanner QR',
                'supports_quick_setup' => true,
            ],
        ];

        $completed = count(array_filter($steps, fn (array $s) => $s['done']));
        $total = count($steps);
        $percent = (int) round(($completed / max(1, $total)) * 100);

        return [
            'completed' => $completed,
            'total' => $total,
            'percent' => $percent,
            'is_complete' => $completed === $total,
            'steps' => $steps,
        ];
    }

    /**
     * @return array<string, array{label:string, description:string, levels:array<int, string>, categories:array<int, array{name:string, group_type:string}>, subjects:array<int, array{code:string, name:string, category:string}>}>
     */
    public function presetLevels(): array
    {
        return [
            'sd' => [
                'label' => 'SD / MI (Kelas 1 – 6)',
                'description' => '6 tingkat kelas + 10 mata pelajaran standar Kurikulum Merdeka SD/MI.',
                'levels' => ['1', '2', '3', '4', '5', '6'],
                'categories' => [
                    ['name' => 'Reguler', 'group_type' => ClassCategory::GROUP_PROGRAM],
                ],
                'subjects' => [
                    ['code' => 'PAI', 'name' => 'Pendidikan Agama & Budi Pekerti', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'PPKN', 'name' => 'Pendidikan Pancasila', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'BIND', 'name' => 'Bahasa Indonesia', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'MTK', 'name' => 'Matematika', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'IPAS', 'name' => 'Ilmu Pengetahuan Alam & Sosial (IPAS)', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'BING', 'name' => 'Bahasa Inggris', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'PJOK', 'name' => 'Pendidikan Jasmani, Olahraga & Kesehatan', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'SENI', 'name' => 'Seni & Budaya', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'MULOK', 'name' => 'Bahasa Daerah / Muatan Lokal', 'category' => Subject::CATEGORY_LOCAL],
                    ['code' => 'PRAM', 'name' => 'Pramuka', 'category' => Subject::CATEGORY_EXTRACURRICULAR],
                ],
            ],
            'smp' => [
                'label' => 'SMP / MTs (Kelas 7 – 9)',
                'description' => '3 tingkat kelas (7, 8, 9) + 11 mata pelajaran standar SMP/MTs.',
                'levels' => ['7', '8', '9'],
                'categories' => [
                    ['name' => 'Reguler', 'group_type' => ClassCategory::GROUP_PROGRAM],
                ],
                'subjects' => [
                    ['code' => 'PAI', 'name' => 'Pendidikan Agama & Budi Pekerti', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'PPKN', 'name' => 'Pendidikan Pancasila', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'BIND', 'name' => 'Bahasa Indonesia', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'MTK', 'name' => 'Matematika', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'IPA', 'name' => 'Ilmu Pengetahuan Alam', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'IPS', 'name' => 'Ilmu Pengetahuan Sosial', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'BING', 'name' => 'Bahasa Inggris', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'INF', 'name' => 'Informatika', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'PJOK', 'name' => 'Pendidikan Jasmani, Olahraga & Kesehatan', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'SENI', 'name' => 'Seni Budaya & Prakarya', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'MULOK', 'name' => 'Muatan Lokal', 'category' => Subject::CATEGORY_LOCAL],
                ],
            ],
            'sma' => [
                'label' => 'SMA / MA (Kelas 10 – 12)',
                'description' => '3 tingkat kelas (10, 11, 12) + 13 mata pelajaran wajib & peminatan SMA/MA.',
                'levels' => ['10', '11', '12'],
                'categories' => [
                    ['name' => 'Umum', 'group_type' => ClassCategory::GROUP_PROGRAM],
                    ['name' => 'MIPA', 'group_type' => ClassCategory::GROUP_MAJOR],
                    ['name' => 'IPS', 'group_type' => ClassCategory::GROUP_MAJOR],
                ],
                'subjects' => [
                    ['code' => 'PAI', 'name' => 'Pendidikan Agama & Budi Pekerti', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'PPKN', 'name' => 'Pendidikan Pancasila', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'BIND', 'name' => 'Bahasa Indonesia', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'MTK', 'name' => 'Matematika', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'BING', 'name' => 'Bahasa Inggris', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'SEJ', 'name' => 'Sejarah', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'FIS', 'name' => 'Fisika', 'category' => Subject::CATEGORY_ELECTIVE],
                    ['code' => 'KIM', 'name' => 'Kimia', 'category' => Subject::CATEGORY_ELECTIVE],
                    ['code' => 'BIO', 'name' => 'Biologi', 'category' => Subject::CATEGORY_ELECTIVE],
                    ['code' => 'EKO', 'name' => 'Ekonomi', 'category' => Subject::CATEGORY_ELECTIVE],
                    ['code' => 'SOS', 'name' => 'Sosiologi', 'category' => Subject::CATEGORY_ELECTIVE],
                    ['code' => 'INF', 'name' => 'Informatika', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'PJOK', 'name' => 'Pendidikan Jasmani, Olahraga & Kesehatan', 'category' => Subject::CATEGORY_CORE],
                ],
            ],
            'smk' => [
                'label' => 'SMK (Kelas 10 – 12)',
                'description' => '3 tingkat kelas (10, 11, 12) + 11 mata pelajaran umum & produktif kejuruan.',
                'levels' => ['10', '11', '12'],
                'categories' => [
                    ['name' => 'Kejuruan', 'group_type' => ClassCategory::GROUP_MAJOR],
                ],
                'subjects' => [
                    ['code' => 'PAI', 'name' => 'Pendidikan Agama & Budi Pekerti', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'PPKN', 'name' => 'Pendidikan Pancasila', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'BIND', 'name' => 'Bahasa Indonesia', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'MTK', 'name' => 'Matematika', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'BING', 'name' => 'Bahasa Inggris', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'SEJ', 'name' => 'Sejarah', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'IPAS', 'name' => 'Projek IPAS', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'INF', 'name' => 'Informatika', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'PJOK', 'name' => 'Pendidikan Jasmani, Olahraga & Kesehatan', 'category' => Subject::CATEGORY_CORE],
                    ['code' => 'PKWU', 'name' => 'Projek Kreatif & Kewirausahaan', 'category' => Subject::CATEGORY_ELECTIVE],
                    ['code' => 'PROD', 'name' => 'Konsentrasi Keahlian / Produktif', 'category' => Subject::CATEGORY_ELECTIVE],
                ],
            ],
        ];
    }

    /**
     * Applies idempotent 1-Click Quick Setup for a school.
     *
     * @param  array{
     *     level:string,
     *     academic_year:string,
     *     active_semester:string,
     *     classes_per_level:int,
     *     school_days_mode:string,
     *     create_terms:bool,
     *     create_holidays:bool,
     *     create_subjects:bool,
     *     create_classes:bool,
     *     create_fee_types:bool,
     *     create_report_template:bool
     * }  $options
     * @return array<string, int>
     */
    public function applyQuickSetup(School $school, array $options): array
    {
        $presets = $this->presetLevels();
        $preset = $presets[$options['level']] ?? $presets['smp'];
        $academicYear = trim($options['academic_year']);
        $activeSemester = $options['active_semester'] === AcademicTerm::SEMESTER_EVEN
            ? AcademicTerm::SEMESTER_EVEN
            : AcademicTerm::SEMESTER_ODD;
        $classesPerLevel = max(1, min(8, (int) $options['classes_per_level']));

        $years = explode('/', $academicYear);
        $startYear = isset($years[0]) && is_numeric($years[0]) ? (int) $years[0] : (int) now()->year;
        $endYear = isset($years[1]) && is_numeric($years[1]) ? (int) $years[1] : $startYear + 1;

        $counts = [
            'terms' => 0,
            'holidays' => 0,
            'subjects' => 0,
            'classes' => 0,
            'fee_types' => 0,
            'report_templates' => 0,
        ];

        DB::transaction(function () use (
            $school,
            $preset,
            $academicYear,
            $activeSemester,
            $classesPerLevel,
            $startYear,
            $endYear,
            $options,
            &$counts
        ): void {
            // Update operational school days (5 or 6 days) + active academic year
            $schoolDays = ($options['school_days_mode'] ?? '5days') === '6days'
                ? [1, 2, 3, 4, 5, 6]
                : [1, 2, 3, 4, 5];

            $school->update([
                'active_academic_year' => $academicYear,
                'student_school_days' => $schoolDays,
                'teacher_school_days' => $schoolDays,
            ]);

            $activeTermId = $school->activeTerm()?->id;

            // 1. Academic Terms (Ganjil & Genap)
            if (! empty($options['create_terms'])) {
                $odd = AcademicTerm::withoutSchoolScope()->firstOrCreate(
                    [
                        'school_id' => $school->id,
                        'academic_year' => $academicYear,
                        'semester' => AcademicTerm::SEMESTER_ODD,
                    ],
                    [
                        'label' => "{$academicYear} · Ganjil",
                        'start_date' => "{$startYear}-07-13",
                        'end_date' => "{$startYear}-12-19",
                        'is_active' => false,
                    ]
                );
                if ($odd->wasRecentlyCreated) {
                    $counts['terms']++;
                }

                $even = AcademicTerm::withoutSchoolScope()->firstOrCreate(
                    [
                        'school_id' => $school->id,
                        'academic_year' => $academicYear,
                        'semester' => AcademicTerm::SEMESTER_EVEN,
                    ],
                    [
                        'label' => "{$academicYear} · Genap",
                        'start_date' => "{$endYear}-01-04",
                        'end_date' => "{$endYear}-06-19",
                        'is_active' => false,
                    ]
                );
                if ($even->wasRecentlyCreated) {
                    $counts['terms']++;
                }

                AcademicTerm::withoutSchoolScope()
                    ->where('school_id', $school->id)
                    ->update(['is_active' => false]);

                $chosen = $activeSemester === AcademicTerm::SEMESTER_EVEN ? $even : $odd;
                $chosen->update(['is_active' => true]);
                $activeTermId = $chosen->id;
            }

            // 2. Indonesian Academic Calendar Holidays
            if (! empty($options['create_holidays'])) {
                $defaultHolidays = [
                    ['title' => 'Hari Kemerdekaan RI (17 Agustus)', 'type' => SchoolHoliday::TYPE_NATIONAL_HOLIDAY, 'start' => "{$startYear}-08-17", 'end' => "{$startYear}-08-17"],
                    ['title' => 'Libur Akhir Semester Ganjil', 'type' => SchoolHoliday::TYPE_SEMESTER_BREAK, 'start' => "{$startYear}-12-21", 'end' => "{$startYear}-12-31"],
                    ['title' => 'Hari Raya Natal', 'type' => SchoolHoliday::TYPE_NATIONAL_HOLIDAY, 'start' => "{$startYear}-12-25", 'end' => "{$startYear}-12-25"],
                    ['title' => 'Tahun Baru Masehi', 'type' => SchoolHoliday::TYPE_NATIONAL_HOLIDAY, 'start' => "{$endYear}-01-01", 'end' => "{$endYear}-01-01"],
                    ['title' => 'Hari Buruh Internasional', 'type' => SchoolHoliday::TYPE_NATIONAL_HOLIDAY, 'start' => "{$endYear}-05-01", 'end' => "{$endYear}-05-01"],
                    ['title' => 'Hari Lahir Pancasila', 'type' => SchoolHoliday::TYPE_NATIONAL_HOLIDAY, 'start' => "{$endYear}-06-01", 'end' => "{$endYear}-06-01"],
                    ['title' => 'Libur Kenaikan Kelas / Akhir Tahun Ajaran', 'type' => SchoolHoliday::TYPE_SEMESTER_BREAK, 'start' => "{$endYear}-06-22", 'end' => "{$endYear}-07-10"],
                ];

                foreach ($defaultHolidays as $h) {
                    $created = SchoolHoliday::withoutSchoolScope()->firstOrCreate(
                        [
                            'school_id' => $school->id,
                            'title' => $h['title'],
                            'start_date' => $h['start'],
                        ],
                        [
                            'academic_term_id' => $activeTermId,
                            'type' => $h['type'],
                            'target_scope' => SchoolHoliday::SCOPE_ALL,
                            'is_day_off' => true,
                            'end_date' => $h['end'],
                            'notes' => 'Dibuat otomatis via Setup Cepat',
                        ]
                    );
                    if ($created->wasRecentlyCreated) {
                        $counts['holidays']++;
                    }
                }
            }

            // 3. Subjects
            if (! empty($options['create_subjects'])) {
                foreach ($preset['subjects'] as $idx => $subj) {
                    $created = Subject::withoutSchoolScope()->firstOrCreate(
                        [
                            'school_id' => $school->id,
                            'code' => $subj['code'],
                        ],
                        [
                            'name' => $subj['name'],
                            'category' => $subj['category'],
                            'kkm' => 75.00,
                            'sort_order' => ($idx + 1) * 10,
                            'is_active' => true,
                        ]
                    );
                    if ($created->wasRecentlyCreated) {
                        $counts['subjects']++;
                    }
                }
            }

            // 4. Class Categories & Academic Classes (Rombel)
            if (! empty($options['create_classes'])) {
                $defaultCategoryId = null;
                foreach ($preset['categories'] as $cat) {
                    $catModel = ClassCategory::withoutSchoolScope()->firstOrCreate(
                        [
                            'school_id' => $school->id,
                            'name' => $cat['name'],
                        ],
                        [
                            'group_type' => $cat['group_type'],
                            'is_active' => true,
                        ]
                    );
                    $defaultCategoryId ??= $catModel->id;
                }

                $letters = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
                foreach ($preset['levels'] as $level) {
                    for ($i = 0; $i < $classesPerLevel; $i++) {
                        $suffix = $letters[$i] ?? (string) ($i + 1);
                        $className = "Kelas {$level}{$suffix}";
                        $created = AcademicClass::withoutSchoolScope()->firstOrCreate(
                            [
                                'school_id' => $school->id,
                                'name' => $className,
                                'academic_year' => $academicYear,
                            ],
                            [
                                'level' => $level,
                                'cohort_year' => (string) $startYear,
                                'class_category_id' => $defaultCategoryId,
                                'capacity' => 36,
                            ]
                        );
                        if ($created->wasRecentlyCreated) {
                            $counts['classes']++;
                        }
                    }
                }
            }

            // 5. Default Fee Types (Keuangan & SPP)
            if (! empty($options['create_fee_types'])) {
                $defaultFees = [
                    ['name' => 'SPP Bulanan', 'category' => FeeType::CATEGORY_MONTHLY, 'amount' => 250000],
                    ['name' => 'Uang Kegiatan Tahunan', 'category' => FeeType::CATEGORY_ANNUAL, 'amount' => 500000],
                    ['name' => 'Seragam & Buku Paket', 'category' => FeeType::CATEGORY_ONCE, 'amount' => 750000],
                ];

                foreach ($defaultFees as $fee) {
                    $created = FeeType::withoutSchoolScope()->firstOrCreate(
                        [
                            'school_id' => $school->id,
                            'name' => $fee['name'],
                        ],
                        [
                            'category' => $fee['category'],
                            'default_amount' => $fee['amount'],
                            'is_active' => true,
                        ]
                    );
                    if ($created->wasRecentlyCreated) {
                        $counts['fee_types']++;
                    }
                }
            }

            // 6. Default Report Card Template
            if (! empty($options['create_report_template'])) {
                $hasDefault = ReportTemplate::withoutSchoolScope()
                    ->where('school_id', $school->id)
                    ->where('is_default', true)
                    ->exists();

                $created = ReportTemplate::withoutSchoolScope()->firstOrCreate(
                    [
                        'school_id' => $school->id,
                        'code' => 'MERDEKA-STD',
                    ],
                    [
                        'name' => 'Raport Kurikulum Merdeka Standar',
                        'curriculum' => ReportTemplate::CURRICULUM_MERDEKA,
                        'paper_size' => 'A4',
                        'layout_style' => 'classic',
                        'show_school_logo' => true,
                        'show_ranking' => false,
                        'show_attendance' => true,
                        'show_extracurricular' => true,
                        'show_notes' => true,
                        'weight_assignment' => 40,
                        'weight_midterm' => 30,
                        'weight_final' => 30,
                        'is_default' => ! $hasDefault,
                        'is_active' => true,
                    ]
                );
                if ($created->wasRecentlyCreated) {
                    $counts['report_templates']++;
                }
            }
        });

        return $counts;
    }
}
