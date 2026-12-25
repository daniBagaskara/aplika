<?php

namespace Database\Seeders;

use App\Enums\BillingCycle;
use App\Enums\InvoiceStatus;
use App\Enums\SchoolStatus;
use App\Enums\UserRole;
use App\Models\AcademicClass;
use App\Models\AcademicTerm;
use App\Models\Asset;
use App\Models\AssetLog;
use App\Models\Attendance;
use App\Models\ClassCategory;
use App\Models\ClassSchedule;
use App\Models\ExamCard;
use App\Models\ExamEvent;
use App\Models\ExamSchedule;
use App\Models\FeeType;
use App\Models\Invoice;
use App\Models\Letter;
use App\Models\LetterTemplate;
use App\Models\Opportunity;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\PpdbApplicant;
use App\Models\PpdbWave;
use App\Models\ReportCard;
use App\Models\ReportTemplate;
use App\Models\School;
use App\Models\SchoolUnit;
use App\Models\Student;
use App\Models\StudentBill;
use App\Models\StudentGrade;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\LetterService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class FullSmpTenantSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PlanSeeder::class,
            SuperAdminSeeder::class,
        ]);

        $premium = Plan::query()->where('code', Plan::CODE_PREMIUM)->firstOrFail();

        // 1. Sekolah / Tenant Utama (SMP Cendekia Nusantara)
        $school = School::query()->updateOrCreate(
            ['npsn_or_code' => '20269901'],
            [
                'name' => 'SMP Cendekia Nusantara',
                'parent_institution' => 'YAYASAN PENDIDIKAN CENDEKIA NUSANTARA',
                'letterhead_title' => 'YAYASAN PENDIDIKAN CENDEKIA NUSANTARA',
                'letterhead_subtitle' => 'Jl. Dipatiukur No. 88, Coblong, Kota Bandung, Jawa Barat 40132',
                'accreditation' => 'A (Unggul)',
                'nss' => '202026012345',
                'email' => 'tatausaha@smpcendekia.sch.id',
                'website' => 'www.smpcendekia.sch.id',
                'phone' => '(022) 2504-8899',
                'city' => 'Bandung',
                'address' => 'Jl. Dipatiukur No. 88, Coblong, Kota Bandung, Jawa Barat 40132',
                'active_academic_year' => '2026/2027',
                'letter_number_format' => '{seq}/SMP-CN/{month_roman}/{year}',
                'signatory_name' => 'Dr. H. Ahmad Darmawan, S.Pd., M.Pd.',
                'signatory_title' => 'Kepala Sekolah',
                'signatory_nip' => '197405121999031008',
                'ppdb_open' => true,
                'ppdb_wave_label' => 'Gelombang 1 - Tahun Ajaran 2027/2028',
                'require_paid_for_exam_card' => false,
                'plan_id' => $premium->id,
                'status' => SchoolStatus::Active,
                'trial_ends_at' => null,
                'subscription_ends_at' => now()->addYear(),
            ]
        );

        // Generate real PNG assets (Logo Kiri, Logo Kanan, TTD Kepsek, Stempel Sekolah)
        $this->generateSchoolAssets($school);

        // Invoice langganan lunas
        Invoice::withoutSchoolScope()->updateOrCreate(
            ['invoice_number' => 'INV-CN-2026-0001'],
            [
                'school_id' => $school->id,
                'plan_id' => $premium->id,
                'billing_cycle' => BillingCycle::Annual,
                'amount' => $premium->annual_price,
                'status' => InvoiceStatus::Paid,
                'period_start' => now()->toDateString(),
                'period_end' => now()->addYear()->toDateString(),
                'paid_at' => now(),
                'notes' => 'Aktivasi Tahunan Paket Premium - SMP Cendekia Nusantara',
            ]
        );

        // 2. Unit & Semester
        $unitMain = SchoolUnit::withoutSchoolScope()->updateOrCreate(
            ['school_id' => $school->id, 'code' => 'SMP-CN'],
            [
                'name' => 'SMP Cendekia Nusantara',
                'level' => 'SMP',
                'head_name' => 'Dr. H. Ahmad Darmawan, S.Pd., M.Pd.',
                'address' => $school->address,
                'is_active' => true,
            ]
        );
        SchoolUnit::withoutSchoolScope()->updateOrCreate(
            ['school_id' => $school->id, 'code' => 'PRG-THFZ'],
            [
                'name' => 'Program Tahfidz & Sains',
                'level' => 'SMP',
                'head_name' => 'Ust. Muhammad Iqbal, S.Pd.I.',
                'address' => $school->address,
                'is_active' => true,
            ]
        );

        AcademicTerm::withoutSchoolScope()->updateOrCreate(
            ['school_id' => $school->id, 'academic_year' => '2025/2026', 'semester' => AcademicTerm::SEMESTER_EVEN],
            [
                'label' => '2025/2026 · Genap',
                'start_date' => '2026-01-05',
                'end_date' => '2026-06-20',
                'is_active' => false,
            ]
        );
        $activeTerm = AcademicTerm::withoutSchoolScope()->updateOrCreate(
            ['school_id' => $school->id, 'academic_year' => '2026/2027', 'semester' => AcademicTerm::SEMESTER_ODD],
            [
                'label' => '2026/2027 · Ganjil',
                'start_date' => '2026-07-13',
                'end_date' => '2026-12-22',
                'is_active' => true,
            ]
        );

        // 3. Akun Pengguna Staf Inti
        $adminUser = User::withoutSchoolScope()->updateOrCreate(
            ['email' => 'admin@smpcendekia.sch.id'],
            ['school_id' => $school->id, 'name' => 'Rizki Pratama, S.Kom.', 'password' => 'password123', 'role' => UserRole::SchoolAdmin, 'is_active' => true]
        );
        $principalUser = User::withoutSchoolScope()->updateOrCreate(
            ['email' => 'kepsek@smpcendekia.sch.id'],
            ['school_id' => $school->id, 'name' => 'Dr. H. Ahmad Darmawan, S.Pd., M.Pd.', 'password' => 'password123', 'role' => UserRole::Principal, 'is_active' => true]
        );
        $treasurerUser = User::withoutSchoolScope()->updateOrCreate(
            ['email' => 'bendahara@smpcendekia.sch.id'],
            ['school_id' => $school->id, 'name' => 'Siti Aminah, S.E.', 'password' => 'password123', 'role' => UserRole::Treasurer, 'is_active' => true]
        );
        $teacherUser = User::withoutSchoolScope()->updateOrCreate(
            ['email' => 'guru@smpcendekia.sch.id'],
            ['school_id' => $school->id, 'name' => 'Dra. Sri Rahayu, M.Pd.', 'password' => 'password123', 'role' => UserRole::Teacher, 'is_active' => true]
        );

        // 4. Guru & Staf Lengkap (23 orang)
        $teacherSpecs = [
            ['name' => 'Dr. H. Ahmad Darmawan, S.Pd., M.Pd.', 'nip' => '197405121999031008', 'pos' => 'Kepala Sekolah', 'user_id' => $principalUser->id],
            ['name' => 'Dra. Sri Rahayu, M.Pd.', 'nip' => '197808142003122004', 'pos' => 'Wakasek Kurikulum / Guru Matematika', 'user_id' => $teacherUser->id],
            ['name' => 'H. Hendra Gunawan, S.Pd., M.Si.', 'nip' => '198002192005011006', 'pos' => 'Wakasek Kesiswaan / Guru IPA', 'user_id' => null],
            ['name' => 'Siti Aminah, S.E.', 'nip' => '198604222010012011', 'pos' => 'Bendahara Sekolah', 'user_id' => $treasurerUser->id],
            ['name' => 'Rizki Pratama, S.Kom.', 'nip' => '199301152019031005', 'pos' => 'Kepala Tata Usaha / Operator', 'user_id' => $adminUser->id],
            ['name' => 'Ust. Muhammad Iqbal, S.Pd.I.', 'nip' => '198709102011011009', 'pos' => 'Guru PAI & Pembina Tahfidz', 'user_id' => null],
            ['name' => 'Lestari Wulandari, S.Pd.', 'nip' => '198506032009022003', 'pos' => 'Guru Bahasa Indonesia', 'user_id' => null],
            ['name' => 'Dedi Kurniawan, S.Pd.', 'nip' => '198411252008011007', 'pos' => 'Guru Bahasa Inggris', 'user_id' => null],
            ['name' => 'Ratna Dewi, S.Pd.', 'nip' => '198903172014022005', 'pos' => 'Guru IPS', 'user_id' => null],
            ['name' => 'Bambang Suryadi, S.Pd.', 'nip' => '198207082006041012', 'pos' => 'Guru PJOK', 'user_id' => null],
            ['name' => 'Ayu Puspita, S.Pd.', 'nip' => '199012042015032008', 'pos' => 'Guru Matematika', 'user_id' => null],
            ['name' => 'Fajar Nugroho, S.Kom.', 'nip' => '199205212018011003', 'pos' => 'Guru Informatika', 'user_id' => null],
            ['name' => 'Nita Kusumawati, S.Sn.', 'nip' => '198809292013012006', 'pos' => 'Guru Seni Budaya', 'user_id' => null],
            ['name' => 'Yudi Hartono, S.Pd.', 'nip' => '198301132007011004', 'pos' => 'Guru PPKn', 'user_id' => null],
            ['name' => 'Rina Marlina, S.Pd.', 'nip' => '199104182016022007', 'pos' => 'Guru Bahasa Indonesia', 'user_id' => null],
            ['name' => 'Taufik Hidayat, S.Si.', 'nip' => '198608112010011008', 'pos' => 'Guru IPA', 'user_id' => null],
            ['name' => 'Maya Sari, S.Pd.', 'nip' => '199402062019032012', 'pos' => 'Guru Bahasa Inggris', 'user_id' => null],
            ['name' => 'Arif Rahman, S.Pd.', 'nip' => '198910152014021004', 'pos' => 'Guru IPS', 'user_id' => null],
            ['name' => 'Dewi Anggraini, S.Psi.', 'nip' => '199007232015032009', 'pos' => 'Guru Bimbingan Konseling', 'user_id' => null],
            ['name' => 'Asep Saepudin, S.Pd.', 'nip' => '198703092012011006', 'pos' => 'Guru Bahasa Sunda', 'user_id' => null],
            ['name' => 'Wulan Oktaviani, S.Pd.', 'nip' => '199310122020122005', 'pos' => 'Guru Prakarya', 'user_id' => null],
            ['name' => 'Heri Susanto, A.Md.', 'nip' => '198805012011011010', 'pos' => 'Pustakawan', 'user_id' => null],
            ['name' => 'Nurul Hidayah, S.Pd.', 'nip' => '199506282022032007', 'pos' => 'Staf Administrasi & Laboran', 'user_id' => null],
        ];

        $teachers = [];
        foreach ($teacherSpecs as $idx => $tSpec) {
            $teachers[] = Teacher::withoutSchoolScope()->updateOrCreate(
                ['school_id' => $school->id, 'full_name' => $tSpec['name']],
                [
                    'user_id' => $tSpec['user_id'],
                    'nip_or_nuptk' => $tSpec['nip'],
                    'phone' => '081321'.str_pad((string) (100000 + $idx * 137), 6, '0', STR_PAD_LEFT),
                    'position' => $tSpec['pos'],
                    'status' => 'active',
                ]
            );
        }

        // Wali kelas diambil dari index 5..19 (15 guru aktif)
        $homeroomPool = array_slice($teachers, 5, 15);

        // 5. Kategori Kelas & 15 Kelas (7A-7E, 8A-8E, 9A-9E)
        $catUnggulan = ClassCategory::withoutSchoolScope()->updateOrCreate(
            ['school_id' => $school->id, 'name' => 'Unggulan'],
            ['group_type' => ClassCategory::GROUP_EXCELLENCE, 'description' => 'Kelas akselerasi sains & literasi.', 'is_active' => true]
        );
        $catBilingual = ClassCategory::withoutSchoolScope()->updateOrCreate(
            ['school_id' => $school->id, 'name' => 'Bilingual'],
            ['group_type' => ClassCategory::GROUP_PROGRAM, 'description' => 'Pengantar bahasa Inggris & Indonesia.', 'is_active' => true]
        );
        $catReguler = ClassCategory::withoutSchoolScope()->updateOrCreate(
            ['school_id' => $school->id, 'name' => 'Reguler'],
            ['group_type' => ClassCategory::GROUP_PROGRAM, 'description' => 'Program reguler Kurikulum Merdeka.', 'is_active' => true]
        );

        $classes = [];
        $classIdx = 0;
        foreach (['7' => '2026', '8' => '2025', '9' => '2024'] as $level => $cohortYear) {
            foreach (['A', 'B', 'C', 'D', 'E'] as $section) {
                $cat = match ($section) {
                    'A' => $catUnggulan,
                    'B' => $catBilingual,
                    default => $catReguler,
                };
                $classes[] = AcademicClass::withoutSchoolScope()->updateOrCreate(
                    ['school_id' => $school->id, 'name' => "{$level}{$section}", 'academic_year' => '2026/2027'],
                    [
                        'unit_id' => $unitMain->id,
                        'level' => $level,
                        'cohort_year' => $cohortYear,
                        'class_category_id' => $cat->id,
                        'category' => $cat->name,
                        'homeroom_teacher_id' => $homeroomPool[$classIdx]->id ?? null,
                        'capacity' => 32,
                    ]
                );
                $classIdx++;
            }
        }

        // 6. Siswa Lengkap (20 siswa × 15 kelas = 300 siswa aktif + 6 alumni lulus)
        $maleFirst = ['Aditya', 'Alif', 'Arga', 'Bagas', 'Bima', 'Daffa', 'Danang', 'Ega', 'Farel', 'Farhan', 'Galih', 'Gilang', 'Hafiz', 'Ilham', 'Kevan', 'Luthfi', 'Naufal', 'Raka', 'Rafi', 'Reza', 'Rizky', 'Satria', 'Tegar', 'Zaki'];
        $femaleFirst = ['Adinda', 'Aisyah', 'Alya', 'Amira', 'Anisa', 'Aulia', 'Bella', 'Citra', 'Dina', 'Farah', 'Gita', 'Hana', 'Intan', 'Jihan', 'Keysha', 'Kirana', 'Laila', 'Maya', 'Nadia', 'Putri', 'Rania', 'Salma', 'Salsabila', 'Zahra'];
        $lastNames = ['Pratama', 'Rahmawati', 'Saputra', 'Wijaya', 'Hidayat', 'Kusuma', 'Permata', 'Nugroho', 'Sari', 'Fauzan', 'Setiawan', 'Mahendra', 'Lestari', 'Ramadhan', 'Purnama', 'Santoso', 'Kurnia', 'Suryana', 'Hapsari', 'Mulyani'];
        $streets = ['Jl. Dago', 'Jl. Sukajadi', 'Jl. Buah Batu', 'Jl. Cihampelas', 'Jl. Pasteur', 'Jl. Antapani', 'Jl. Setiabudi', 'Jl. Kiaracondong', 'Jl. Cikutra', 'Jl. Pasir Kaliki'];
        $parentPrefix = ['Bpk. Agus', 'Bpk. Bambang', 'Bpk. Dedi', 'Bpk. Eko', 'Bpk. Hendra', 'Bpk. Irwan', 'Bpk. Joko', 'Bpk. Ridwan', 'Bpk. Rudi', 'Bpk. Wahyu'];

        $allStudents = [];
        $counter = 1;
        foreach ($classes as $cIdx => $class) {
            $ageBase = match ($class->level) {
                '7' => 12,
                '8' => 13,
                default => 14,
            };

            for ($i = 1; $i <= 20; $i++) {
                $isFemale = $i % 2 === 0;
                $first = $isFemale
                    ? $femaleFirst[($counter + $cIdx * 3) % count($femaleFirst)]
                    : $maleFirst[($counter + $cIdx * 5) % count($maleFirst)];
                $last = $lastNames[($counter * 3 + $i + $cIdx) % count($lastNames)];
                $nis = $class->cohort_year.str_pad((string) $counter, 4, '0', STR_PAD_LEFT);
                $nisn = '00'.($class->cohort_year % 100).str_pad((string) ($counter * 17 + 1000), 6, '0', STR_PAD_LEFT);
                $street = $streets[($counter + $i) % count($streets)];
                $rt = str_pad((string) (($i % 9) + 1), 2, '0', STR_PAD_LEFT);
                $rw = str_pad((string) (($cIdx % 6) + 1), 2, '0', STR_PAD_LEFT);

                $student = Student::withoutSchoolScope()->updateOrCreate(
                    ['school_id' => $school->id, 'nis' => $nis],
                    [
                        'unit_id' => $unitMain->id,
                        'class_id' => $class->id,
                        'cohort_year' => $class->cohort_year,
                        'nisn' => $nisn,
                        'full_name' => "{$first} {$last}",
                        'gender' => $isFemale ? 'P' : 'L',
                        'birth_place' => $i % 5 === 0 ? 'Jakarta' : ($i % 3 === 0 ? 'Cimahi' : 'Bandung'),
                        'birth_date' => now()->subYears($ageBase)->subMonths($i % 11)->subDays(($counter * 3) % 27)->toDateString(),
                        'parent_name' => $parentPrefix[$counter % count($parentPrefix)].' '.$last,
                        'parent_phone' => '081224'.str_pad((string) (100000 + $counter * 17), 6, '0', STR_PAD_LEFT),
                        'address' => "{$street} No. ".(($counter % 95) + 5).", RT {$rt}/RW {$rw}, Kota Bandung",
                        'status' => 'active',
                    ]
                );
                $allStudents[] = $student;
                $counter++;
            }
        }

        // 6 Alumni lulus (Arsip)
        for ($a = 1; $a <= 6; $a++) {
            $first = $a % 2 === 0 ? $femaleFirst[$a] : $maleFirst[$a];
            $last = $lastNames[$a + 4];
            Student::withoutSchoolScope()->updateOrCreate(
                ['school_id' => $school->id, 'nis' => '2023900'.$a],
                [
                    'unit_id' => $unitMain->id,
                    'class_id' => null,
                    'cohort_year' => '2023',
                    'nisn' => '001099000'.$a,
                    'full_name' => "{$first} {$last}",
                    'gender' => $a % 2 === 0 ? 'P' : 'L',
                    'birth_place' => 'Bandung',
                    'birth_date' => now()->subYears(16)->subDays($a * 12)->toDateString(),
                    'parent_name' => $parentPrefix[$a % count($parentPrefix)].' '.$last,
                    'parent_phone' => '08129900010'.$a,
                    'address' => 'Jl. Merdeka No. '.$a.', Kota Bandung',
                    'status' => 'graduated',
                ]
            );
        }

        // 5 Akun Portal Siswa siap login
        foreach (array_slice($allStudents, 0, 5) as $sIdx => $st) {
            $email = $sIdx === 0 ? 'siswa@smpcendekia.sch.id' : 'siswa'.($sIdx + 1).'@smpcendekia.sch.id';
            $su = User::withoutSchoolScope()->updateOrCreate(
                ['email' => $email],
                ['school_id' => $school->id, 'name' => $st->full_name, 'password' => 'password123', 'role' => UserRole::Student, 'is_active' => true]
            );
            $st->update(['user_id' => $su->id]);
        }

        // 7. Mata Pelajaran SMP Lengkap (12 mapel)
        $subjectSpecs = [
            ['code' => 'PAI', 'name' => 'Pendidikan Agama & Budi Pekerti', 'cat' => Subject::CATEGORY_CORE, 'kkm' => 78],
            ['code' => 'PPKN', 'name' => 'Pendidikan Pancasila', 'cat' => Subject::CATEGORY_CORE, 'kkm' => 76],
            ['code' => 'BIN', 'name' => 'Bahasa Indonesia', 'cat' => Subject::CATEGORY_CORE, 'kkm' => 78],
            ['code' => 'MTK', 'name' => 'Matematika', 'cat' => Subject::CATEGORY_CORE, 'kkm' => 75],
            ['code' => 'IPA', 'name' => 'Ilmu Pengetahuan Alam', 'cat' => Subject::CATEGORY_CORE, 'kkm' => 75],
            ['code' => 'IPS', 'name' => 'Ilmu Pengetahuan Sosial', 'cat' => Subject::CATEGORY_CORE, 'kkm' => 76],
            ['code' => 'BIG', 'name' => 'Bahasa Inggris', 'cat' => Subject::CATEGORY_CORE, 'kkm' => 75],
            ['code' => 'PJOK', 'name' => 'Pendidikan Jasmani, Olahraga & Kesehatan', 'cat' => Subject::CATEGORY_CORE, 'kkm' => 80],
            ['code' => 'INF', 'name' => 'Informatika', 'cat' => Subject::CATEGORY_CORE, 'kkm' => 78],
            ['code' => 'SBK', 'name' => 'Seni Budaya', 'cat' => Subject::CATEGORY_CORE, 'kkm' => 78],
            ['code' => 'PRK', 'name' => 'Prakarya', 'cat' => Subject::CATEGORY_CORE, 'kkm' => 78],
            ['code' => 'BSU', 'name' => 'Bahasa Sunda', 'cat' => Subject::CATEGORY_LOCAL, 'kkm' => 75],
        ];
        $subjects = [];
        foreach ($subjectSpecs as $order => $spec) {
            $subjects[] = Subject::withoutSchoolScope()->updateOrCreate(
                ['school_id' => $school->id, 'code' => $spec['code']],
                ['unit_id' => $unitMain->id, 'name' => $spec['name'], 'category' => $spec['cat'], 'kkm' => $spec['kkm'], 'sort_order' => $order + 1, 'is_active' => true]
            );
        }

        // 8. Jadwal Pelajaran (Senin–Jumat untuk 7A–7E, 8A, 9A)
        $slots = [
            ['start' => '07:00', 'end' => '08:20'],
            ['start' => '08:20', 'end' => '09:40'],
            ['start' => '10:00', 'end' => '11:20'],
        ];
        $scheduleClasses = array_filter($classes, fn (AcademicClass $c) => in_array($c->name, ['7A', '7B', '7C', '7D', '7E', '8A', '9A'], true));
        foreach ($scheduleClasses as $cIdx => $cls) {
            for ($day = 1; $day <= 5; $day++) {
                foreach ($slots as $sIdx => $slot) {
                    $subj = $subjects[($day * 2 + $sIdx + $cIdx) % count($subjects)];
                    $tch = $homeroomPool[($day + $sIdx + $cIdx) % count($homeroomPool)];
                    ClassSchedule::withoutSchoolScope()->updateOrCreate(
                        [
                            'school_id' => $school->id,
                            'academic_term_id' => $activeTerm->id,
                            'class_id' => $cls->id,
                            'day_of_week' => $day,
                            'start_time' => $slot['start'],
                        ],
                        [
                            'subject_id' => $subj->id,
                            'teacher_id' => $tch->id,
                            'end_time' => $slot['end'],
                            'room' => 'R.'.$cls->name,
                        ]
                    );
                }
            }
        }

        // 9. Absensi Harian Siswa (hari ini + 2 hari sebelumnya untuk 7A, 7B, 8A, 9A) & Guru hari ini
        $attPool = [
            Attendance::STATUS_PRESENT, Attendance::STATUS_PRESENT, Attendance::STATUS_PRESENT,
            Attendance::STATUS_PRESENT, Attendance::STATUS_PRESENT, Attendance::STATUS_LATE,
            Attendance::STATUS_SICK, Attendance::STATUS_PERMISSION,
        ];
        $attStudents = array_filter($allStudents, fn (Student $s) => in_array($s->class_id, [$classes[0]->id, $classes[1]->id, $classes[5]->id, $classes[10]->id], true));
        foreach ([0, 1, 2] as $daysAgo) {
            $dateStr = now()->subDays($daysAgo)->toDateString();
            foreach (array_values($attStudents) as $idx => $st) {
                Attendance::withoutSchoolScope()->updateOrCreate(
                    ['school_id' => $school->id, 'attendance_date' => $dateStr, 'target_type' => Attendance::TARGET_STUDENT, 'student_id' => $st->id],
                    ['class_id' => $st->class_id, 'status' => $attPool[($idx + $daysAgo * 3) % count($attPool)]]
                );
            }
        }
        foreach ($teachers as $tIdx => $tch) {
            Attendance::withoutSchoolScope()->updateOrCreate(
                ['school_id' => $school->id, 'attendance_date' => now()->toDateString(), 'target_type' => Attendance::TARGET_TEACHER, 'teacher_id' => $tch->id],
                ['status' => $tIdx === 12 ? Attendance::STATUS_PERMISSION : Attendance::STATUS_PRESENT]
            );
        }

        // 10. Template Raport (3 jenis) + Nilai & Raport kelas 7A & 8A
        $tplMerdeka = ReportTemplate::withoutSchoolScope()->updateOrCreate(
            ['school_id' => $school->id, 'code' => 'RPT-MDK'],
            [
                'name' => 'Raport Kurikulum Merdeka',
                'curriculum' => ReportTemplate::CURRICULUM_MERDEKA,
                'paper_size' => 'A4',
                'layout_style' => 'modern',
                'show_school_logo' => true,
                'show_ranking' => true,
                'show_attendance' => true,
                'show_notes' => true,
                'weight_assignment' => 30,
                'weight_midterm' => 30,
                'weight_final' => 40,
                'header_text' => 'LAPORAN HASIL BELAJAR PESERTA DIDIK',
                'is_default' => true,
                'is_active' => true,
            ]
        );
        ReportTemplate::withoutSchoolScope()->updateOrCreate(
            ['school_id' => $school->id, 'code' => 'RPT-K13'],
            [
                'name' => 'Raport Kurikulum 2013 (K13)',
                'curriculum' => ReportTemplate::CURRICULUM_K13,
                'paper_size' => 'A4',
                'layout_style' => 'classic',
                'weight_assignment' => 30,
                'weight_midterm' => 30,
                'weight_final' => 40,
                'header_text' => 'CAPAIAN HASIL BELAJAR SISWA',
                'is_default' => false,
                'is_active' => true,
            ]
        );
        ReportTemplate::withoutSchoolScope()->updateOrCreate(
            ['school_id' => $school->id, 'code' => 'RPT-THFZ'],
            [
                'name' => 'Raport Tahfidz & Karakter',
                'curriculum' => ReportTemplate::CURRICULUM_CUSTOM,
                'paper_size' => 'A4',
                'layout_style' => 'modern',
                'weight_assignment' => 40,
                'weight_midterm' => 30,
                'weight_final' => 30,
                'header_text' => 'LAPORAN CAPAIAN TAHFIDZ & KARAKTER',
                'is_default' => false,
                'is_active' => true,
            ]
        );

        $class7AStudents = array_values(array_filter($allStudents, fn (Student $s) => $s->class_id === $classes[0]->id));
        foreach ($class7AStudents as $rankIdx => $st) {
            $sum = 0;
            $coreSubjects = array_slice($subjects, 0, 7);
            foreach ($coreSubjects as $sIdx => $subj) {
                $score = min(98, max(76, 94 - ($rankIdx % 10) * 1.5 + ($sIdx % 3)));
                StudentGrade::withoutSchoolScope()->updateOrCreate(
                    ['school_id' => $school->id, 'academic_term_id' => $activeTerm->id, 'student_id' => $st->id, 'subject_id' => $subj->id],
                    [
                        'class_id' => $st->class_id,
                        'assignment_score' => min(100, $score + 1),
                        'midterm_score' => max(70, $score - 2),
                        'final_score' => min(100, $score + 1),
                        'skill_score' => min(100, $score + 2),
                        'final_numeric' => $score,
                        'predicate' => $tplMerdeka->predicateFor($score),
                        'competency_note' => 'Menunjukkan penguasaan kompetensi yang sangat baik.',
                    ]
                );
                $sum += $score;
            }

            $avg = round($sum / count($coreSubjects), 1);
            $isPublished = $rankIdx < 12;
            ReportCard::withoutSchoolScope()->updateOrCreate(
                ['school_id' => $school->id, 'academic_term_id' => $activeTerm->id, 'student_id' => $st->id],
                [
                    'class_id' => $st->class_id,
                    'report_template_id' => $tplMerdeka->id,
                    'status' => $isPublished ? ReportCard::STATUS_PUBLISHED : ReportCard::STATUS_DRAFT,
                    'average_score' => $avg,
                    'class_rank' => $rankIdx + 1,
                    'attendance_snapshot_json' => ['sick' => $rankIdx % 2, 'permission' => $rankIdx % 3 === 0 ? 1 : 0, 'absent' => 0],
                    'homeroom_note' => 'Pertahankan semangat belajar dan kedisiplinan di kelas.',
                    'published_at' => $isPublished ? now() : null,
                ]
            );
        }

        // 11. Ujian & Kartu Ujian
        $examEvent = ExamEvent::withoutSchoolScope()->updateOrCreate(
            ['school_id' => $school->id, 'academic_term_id' => $activeTerm->id, 'title' => 'UTS Ganjil 2026/2027'],
            [
                'exam_type' => 'uts',
                'start_date' => now()->addDays(5)->toDateString(),
                'end_date' => now()->addDays(11)->toDateString(),
                'is_published' => true,
                'require_paid_bills' => false,
                'card_note' => 'Kartu wajib dibawa saat memasuki ruang ujian.',
            ]
        );
        foreach (array_slice($subjects, 0, 6) as $dIdx => $subj) {
            ExamSchedule::withoutSchoolScope()->updateOrCreate(
                ['school_id' => $school->id, 'exam_event_id' => $examEvent->id, 'subject_id' => $subj->id],
                [
                    'exam_date' => now()->addDays(5 + $dIdx)->toDateString(),
                    'start_time' => '08:00',
                    'end_time' => '09:30',
                    'room' => 'R. Ujian 0'.(($dIdx % 3) + 1),
                ]
            );
        }
        foreach ($class7AStudents as $cIdx => $st) {
            ExamCard::withoutSchoolScope()->updateOrCreate(
                ['school_id' => $school->id, 'exam_event_id' => $examEvent->id, 'student_id' => $st->id],
                [
                    'participant_number' => 'UTS-26-7A-'.str_pad((string) ($cIdx + 1), 2, '0', STR_PAD_LEFT),
                    'room' => 'R. Ujian 01',
                    'seat_number' => str_pad((string) ($cIdx + 1), 2, '0', STR_PAD_LEFT),
                    'issued_at' => now(),
                ]
            );
        }

        // 12. 8 Template Surat Mandiri + 5 Contoh Surat Resmi Jadi
        $letterTemplatesSpec = [
            ['code' => 'TPL-AKTIF', 'name' => 'Surat Keterangan Siswa Aktif', 'subject' => 'Surat Keterangan Siswa Aktif', 'layout' => Letter::LAYOUT_CERTIFICATE, 'body' => "Adalah benar-benar tercatat sebagai peserta didik aktif pada {school_name} Tahun Ajaran {academic_year} dan berkelakuan baik.\n\nDemikian surat keterangan ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya."],
            ['code' => 'TPL-BAIK', 'name' => 'Surat Keterangan Kelakuan Baik', 'subject' => 'Surat Keterangan Kelakuan Baik', 'layout' => Letter::LAYOUT_CERTIFICATE, 'body' => "Adalah benar-benar peserta didik {school_name} Tahun Ajaran {academic_year} yang selama mengikuti pendidikan senantiasa berkelakuan baik dan mematuhi tata tertib sekolah.\n\nDemikian surat keterangan ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana mestinya."],
            ['code' => 'TPL-LULUS', 'name' => 'Surat Keterangan Lulus (SKL)', 'subject' => 'Surat Keterangan Lulus', 'layout' => Letter::LAYOUT_CERTIFICATE, 'body' => "Berdasarkan rapat dewan guru {school_name} Tahun Ajaran {academic_year}, peserta didik tersebut dinyatakan LULUS dari satuan pendidikan.\n\nDemikian surat keterangan ini berlaku sementara hingga ijazah resmi diterbitkan."],
            ['code' => 'TPL-TUGAS', 'name' => 'Surat Tugas Guru / Staf', 'subject' => 'Surat Tugas', 'layout' => Letter::LAYOUT_CERTIFICATE, 'body' => "Memberikan tugas kepada:\n\nNama    : [Nama Guru / Pegawai]\nNIP     : [NIP / NUPTK]\nJabatan : [Jabatan]\n\nUntuk mengikuti kegiatan kedinasan sesuai jadwal yang telah ditetapkan. Demikian surat tugas ini dibuat untuk dilaksanakan dengan penuh tanggung jawab."],
            ['code' => 'TPL-BEASISWA', 'name' => 'Surat Rekomendasi Beasiswa', 'subject' => 'Surat Rekomendasi Beasiswa', 'layout' => Letter::LAYOUT_CERTIFICATE, 'body' => "Dengan ini merekomendasikan peserta didik {student_name} (NIS {student_nis}, Kelas {student_class}) untuk mengikuti program seleksi beasiswa prestasi pada Tahun Ajaran {academic_year}.\n\nDemikian rekomendasi ini diberikan untuk dipergunakan sebagaimana mestinya."],
            ['code' => 'TPL-PINDAH', 'name' => 'Surat Keterangan Pindah Sekolah', 'subject' => 'Surat Keterangan Pindah Sekolah', 'layout' => Letter::LAYOUT_CERTIFICATE, 'body' => "Menerangkan bahwa peserta didik tersebut telah mengajukan permohonan pindah sekolah atas permintaan orang tua/wali ({parent_name}) pada Tahun Ajaran {academic_year}.\n\nSeluruh kewajiban administrasi sekolah telah diselesaikan dengan baik."],
            ['code' => 'TPL-UNDANGAN', 'name' => 'Undangan Rapat Wali Murid', 'subject' => 'Undangan Pertemuan Orang Tua / Wali Murid', 'layout' => Letter::LAYOUT_OFFICIAL, 'body' => "Sehubungan dengan agenda evaluasi pembelajaran Semester Ganjil Tahun Ajaran {academic_year}, kami mengundang Bapak/Ibu untuk hadir pada:\n\nHari / Tanggal : Sabtu, 26 Desember 2026\nWaktu          : 08.30 – 11.00 WIB\nTempat         : Aula {school_name}\n\nAtas perhatian dan kehadirannya kami ucapkan terima kasih."],
            ['code' => 'TPL-EDARAN', 'name' => 'Pemberitahuan / Edaran Akademik', 'subject' => 'Pemberitahuan Jadwal Ujian & Libur Semester', 'layout' => Letter::LAYOUT_OFFICIAL, 'body' => "Dengan ini kami sampaikan jadwal pelaksanaan evaluasi akhir semester serta libur akademik Tahun Ajaran {academic_year}.\n\nMohon Bapak/Ibu orang tua/wali murid turut memantau persiapan belajar putra-putrinya di rumah. Atas kerja samanya kami ucapkan terima kasih."],
        ];
        foreach ($letterTemplatesSpec as $lt) {
            LetterTemplate::withoutSchoolScope()->updateOrCreate(
                ['school_id' => $school->id, 'code' => $lt['code']],
                ['name' => $lt['name'], 'default_subject' => $lt['subject'], 'layout_type' => $lt['layout'], 'body_template' => $lt['body'], 'is_active' => true]
            );
        }

        $letterService = app(LetterService::class);
        $sampleStudent1 = $class7AStudents[0] ?? $allStudents[0];
        $sampleStudent2 = $class7AStudents[1] ?? $allStudents[1];

        $sampleLetters = [
            [
                'letter_number' => '001/SMP-CN/XII/2026',
                'letter_type' => Letter::TYPE_TEMPLATE_BASED,
                'layout_type' => Letter::LAYOUT_CERTIFICATE,
                'paper_size' => Letter::PAPER_A4,
                'template_key' => 'active_student',
                'subject' => 'Surat Keterangan Siswa Aktif',
                'recipient_or_sender' => $sampleStudent1->full_name,
                'student_id' => $sampleStudent1->id,
                'purpose' => 'pengajuan Beasiswa Program Indonesia Pintar (PIP)',
                'show_photo_box' => true,
                'show_digital_signature' => true,
                'show_qr' => true,
                'show_cc' => false,
                'body_or_file' => $letterService->buildDefaultBody('active_student', $school, $sampleStudent1, [
                    'academic_year' => '2026/2027',
                    'semester' => 'Ganjil',
                    'purpose' => 'pengajuan Beasiswa Program Indonesia Pintar (PIP)',
                ]),
            ],
            [
                'letter_number' => '002/SMP-CN/XII/2026',
                'letter_type' => Letter::TYPE_TEMPLATE_BASED,
                'layout_type' => Letter::LAYOUT_CERTIFICATE,
                'paper_size' => Letter::PAPER_F4,
                'template_key' => 'good_conduct',
                'subject' => 'Surat Keterangan Kelakuan Baik',
                'recipient_or_sender' => $sampleStudent2->full_name,
                'student_id' => $sampleStudent2->id,
                'purpose' => 'persyaratan seleksi Olimpiade Sains Nasional (OSN)',
                'show_photo_box' => false,
                'show_digital_signature' => true,
                'show_qr' => true,
                'show_cc' => false,
                'body_or_file' => $letterService->buildDefaultBody('good_conduct', $school, $sampleStudent2, [
                    'academic_year' => '2026/2027',
                    'semester' => 'Ganjil',
                    'purpose' => 'persyaratan seleksi Olimpiade Sains Nasional (OSN)',
                ]),
            ],
            [
                'letter_number' => '003/SMP-CN/XII/2026',
                'letter_type' => Letter::TYPE_TEMPLATE_BASED,
                'layout_type' => Letter::LAYOUT_CERTIFICATE,
                'paper_size' => Letter::PAPER_A4,
                'template_key' => 'assignment',
                'subject' => 'Surat Tugas',
                'recipient_or_sender' => 'Dra. Sri Rahayu, M.Pd.',
                'student_id' => null,
                'purpose' => 'pendampingan peserta OSN Matematika tingkat Kota Bandung',
                'show_photo_box' => false,
                'show_digital_signature' => true,
                'show_qr' => true,
                'show_cc' => false,
                'body_or_file' => "Memberikan tugas kepada:\n\nNama    : Dra. Sri Rahayu, M.Pd.\nNIP     : 197808142003122004\nJabatan : Wakasek Kurikulum / Guru Matematika\n\nUntuk mendampingi delegasi siswa SMP Cendekia Nusantara pada seleksi Olimpiade Sains Nasional (OSN) tingkat Kota Bandung.\n\nDemikian surat tugas ini dibuat untuk dilaksanakan dengan penuh tanggung jawab.",
            ],
            [
                'letter_number' => '004/SMP-CN/XII/2026',
                'letter_type' => Letter::TYPE_TEMPLATE_BASED,
                'layout_type' => Letter::LAYOUT_OFFICIAL,
                'paper_size' => Letter::PAPER_A4,
                'template_key' => 'invitation',
                'subject' => 'Undangan Pembagian Raport Semester Ganjil',
                'attachment_label' => '1 lembar',
                'recipient_or_sender' => 'Bapak/Ibu Orang Tua / Wali Murid Kelas 7A–9E',
                'student_id' => null,
                'show_photo_box' => false,
                'show_digital_signature' => true,
                'show_qr' => true,
                'show_cc' => true,
                'cc_text' => "1. Ketua Yayasan Pendidikan Cendekia Nusantara\n2. Wali Kelas 7A s.d. 9E\n3. Arsip Tata Usaha",
                'body_or_file' => "Sehubungan dengan berakhirnya kegiatan belajar mengajar Semester Ganjil Tahun Ajaran 2026/2027, kami mengundang Bapak/Ibu untuk hadir dalam acara Pembagian Raport pada:\n\nHari / Tanggal : Sabtu, 26 Desember 2026\nWaktu          : 08.30 – 11.30 WIB\nTempat         : Ruang Kelas Masing-Masing SMP Cendekia Nusantara\n\nMengingat pentingnya kegiatan tersebut, kami mengharapkan kehadiran Bapak/Ibu tepat waktu. Atas perhatian dan kerja samanya kami ucapkan terima kasih.",
            ],
            [
                'letter_number' => '005/SMP-CN/XII/2026',
                'letter_type' => Letter::TYPE_OUTGOING,
                'layout_type' => Letter::LAYOUT_OFFICIAL,
                'paper_size' => Letter::PAPER_A4,
                'template_key' => 'cover_letter',
                'subject' => 'Laporan Bulanan Peserta Didik Semester Ganjil',
                'attachment_label' => '1 berkas',
                'recipient_or_sender' => 'Kepala Dinas Pendidikan Kota Bandung',
                'student_id' => null,
                'show_photo_box' => false,
                'show_digital_signature' => true,
                'show_qr' => false,
                'show_cc' => true,
                'cc_text' => "1. Pengawas Pembina SMP\n2. Arsip Sekolah",
                'body_or_file' => $letterService->buildDefaultBody('cover_letter', $school, null, ['academic_year' => '2026/2027']),
            ],
        ];

        foreach ($sampleLetters as $ls) {
            $existing = Letter::withoutSchoolScope()
                ->where('school_id', $school->id)
                ->where('letter_number', $ls['letter_number'])
                ->first();

            Letter::withoutSchoolScope()->updateOrCreate(
                ['school_id' => $school->id, 'letter_number' => $ls['letter_number']],
                [
                    ...$ls,
                    'letter_date' => '2026-12-20',
                    'academic_year' => '2026/2027',
                    'semester' => 'Ganjil',
                    'signatory_name' => $school->signatory_name,
                    'signatory_title' => $school->signatory_title,
                    'signatory_nip' => $school->signatory_nip,
                    'verification_code' => $existing?->verification_code ?: $letterService->generateVerificationCode($school),
                ]
            );
        }

        // 13. Keuangan & SPP (4 jenis tagihan + 4 bulan riwayat)
        $feeSpp = FeeType::withoutSchoolScope()->updateOrCreate(
            ['school_id' => $school->id, 'name' => 'SPP Bulanan'],
            ['category' => FeeType::CATEGORY_MONTHLY, 'default_amount' => 450000, 'is_active' => true]
        );
        FeeType::withoutSchoolScope()->updateOrCreate(
            ['school_id' => $school->id, 'name' => 'Uang Kegiatan Tahunan'],
            ['category' => FeeType::CATEGORY_ANNUAL, 'default_amount' => 850000, 'is_active' => true]
        );
        FeeType::withoutSchoolScope()->updateOrCreate(
            ['school_id' => $school->id, 'name' => 'Seragam & Atribut'],
            ['category' => FeeType::CATEGORY_ONCE, 'default_amount' => 650000, 'is_active' => true]
        );
        FeeType::withoutSchoolScope()->updateOrCreate(
            ['school_id' => $school->id, 'name' => 'Praktikum Lab IPA & Komputer'],
            ['category' => FeeType::CATEGORY_ANNUAL, 'default_amount' => 150000, 'is_active' => true]
        );

        $methods = [Payment::METHOD_TRANSFER, Payment::METHOD_CASH, Payment::METHOD_QRIS];
        foreach ([3, 2, 1, 0] as $monthsAgo) {
            $period = now()->subMonths($monthsAgo);
            foreach (array_slice($allStudents, 0, 15) as $bIdx => $st) {
                $billNo = sprintf('TAG-CN-%s-%03d', $period->format('ym'), $bIdx + 1);
                $status = $monthsAgo > 0
                    ? StudentBill::STATUS_PAID
                    : ($bIdx < 9 ? StudentBill::STATUS_PAID : ($bIdx < 12 ? StudentBill::STATUS_PARTIAL : StudentBill::STATUS_UNPAID));
                $paid = match ($status) {
                    StudentBill::STATUS_PAID => 450000,
                    StudentBill::STATUS_PARTIAL => 200000,
                    default => 0,
                };
                $bill = StudentBill::withoutSchoolScope()->updateOrCreate(
                    ['school_id' => $school->id, 'bill_number' => $billNo],
                    [
                        'student_id' => $st->id,
                        'fee_type_id' => $feeSpp->id,
                        'period_month' => (int) $period->month,
                        'period_year' => (int) $period->year,
                        'period_label' => $period->format('m/Y'),
                        'due_date' => $period->copy()->endOfMonth()->toDateString(),
                        'amount' => 450000,
                        'discount_amount' => $bIdx === 0 ? 50000 : 0,
                        'paid_amount' => $bIdx === 0 && $paid > 0 ? min(400000, $paid) : $paid,
                        'status' => $status,
                    ]
                );
                if ($paid > 0) {
                    $payAmt = $bIdx === 0 ? min(400000, $paid) : $paid;
                    Payment::withoutSchoolScope()->updateOrCreate(
                        ['school_id' => $school->id, 'receipt_number' => sprintf('KWT-CN-%s-%03d', $period->format('ym'), $bIdx + 1)],
                        [
                            'student_bill_id' => $bill->id,
                            'payment_date' => $period->copy()->day(min(20, 5 + $bIdx))->toDateString(),
                            'amount' => $payAmt,
                            'payment_method' => $methods[($bIdx + $monthsAgo) % count($methods)],
                            'received_by' => $treasurerUser->id,
                            'notes' => 'Pembayaran SPP '.$period->format('m/Y'),
                        ]
                    );
                }
            }
        }

        // 14. PPDB Multi-Gelombang & Pendaftar
        $wave1 = PpdbWave::withoutSchoolScope()->updateOrCreate(
            ['school_id' => $school->id, 'name' => 'Gelombang 1 - Jalur Prestasi'],
            ['track' => 'Prestasi', 'quota' => 60, 'start_date' => now()->subDays(10)->toDateString(), 'end_date' => now()->addDays(20)->toDateString(), 'is_active' => true]
        );
        $wave2 = PpdbWave::withoutSchoolScope()->updateOrCreate(
            ['school_id' => $school->id, 'name' => 'Gelombang 2 - Jalur Reguler'],
            ['track' => 'Reguler', 'quota' => 100, 'start_date' => now()->addDays(21)->toDateString(), 'end_date' => now()->addDays(60)->toDateString(), 'is_active' => true]
        );
        foreach ([
            ['code' => 'CN-27-001', 'name' => 'Nizam Alfaro', 'g' => 'L', 'w' => $wave1, 'doc' => PpdbApplicant::DOCUMENT_VERIFIED, 'pay' => PpdbApplicant::PAYMENT_PAID, 'adm' => PpdbApplicant::ADMISSION_ACCEPTED],
            ['code' => 'CN-27-002', 'name' => 'Safa Az Zahra', 'g' => 'P', 'w' => $wave1, 'doc' => PpdbApplicant::DOCUMENT_VERIFIED, 'pay' => PpdbApplicant::PAYMENT_PAID, 'adm' => PpdbApplicant::ADMISSION_ACCEPTED],
            ['code' => 'CN-27-003', 'name' => 'Haidar Malik', 'g' => 'L', 'w' => $wave1, 'doc' => PpdbApplicant::DOCUMENT_PENDING, 'pay' => PpdbApplicant::PAYMENT_PAID, 'adm' => PpdbApplicant::ADMISSION_PENDING],
            ['code' => 'CN-27-004', 'name' => 'Nayla Kirana', 'g' => 'P', 'w' => $wave2, 'doc' => PpdbApplicant::DOCUMENT_PENDING, 'pay' => PpdbApplicant::PAYMENT_UNPAID, 'adm' => PpdbApplicant::ADMISSION_PENDING],
            ['code' => 'CN-27-005', 'name' => 'Damar Prasetyo', 'g' => 'L', 'w' => $wave2, 'doc' => PpdbApplicant::DOCUMENT_VERIFIED, 'pay' => PpdbApplicant::PAYMENT_UNPAID, 'adm' => PpdbApplicant::ADMISSION_PENDING],
        ] as $idx => $pp) {
            PpdbApplicant::withoutSchoolScope()->updateOrCreate(
                ['school_id' => $school->id, 'registration_code' => $pp['code']],
                [
                    'ppdb_wave_id' => $pp['w']->id,
                    'full_name' => $pp['name'],
                    'birth_date' => now()->subYears(12)->subDays($idx * 19)->toDateString(),
                    'gender' => $pp['g'],
                    'parent_name' => 'Orang Tua '.$pp['name'],
                    'parent_phone' => '08152200010'.$idx,
                    'address' => 'Kota Bandung, Jawa Barat',
                    'wave_or_track' => $pp['w']->name,
                    'document_status' => $pp['doc'],
                    'payment_status' => $pp['pay'],
                    'admission_status' => $pp['adm'],
                ]
            );
        }

        // 15. Inventaris & Aset + Log
        $assetSpecs = [
            ['code' => 'CN-AST-001', 'name' => 'Komputer All-in-One Lab TIK', 'cat' => 'Elektronik', 'loc' => 'Lab Komputer 1', 'cond' => Asset::CONDITION_GOOD, 'qty' => 32, 'cost' => 240000000, 'pic' => 'Fajar Nugroho, S.Kom.'],
            ['code' => 'CN-AST-002', 'name' => 'Proyektor Epson EB-X500', 'cat' => 'Elektronik', 'loc' => 'Ruang 7A–9E', 'cond' => Asset::CONDITION_GOOD, 'qty' => 15, 'cost' => 97500000, 'pic' => 'Rizki Pratama, S.Kom.'],
            ['code' => 'CN-AST-003', 'name' => 'Meja & Kursi Siswa Kayu Jati', 'cat' => 'Mebel', 'loc' => 'Seluruh Kelas', 'cond' => Asset::CONDITION_GOOD, 'qty' => 320, 'cost' => 160000000, 'pic' => 'Asep Saepudin, S.Pd.'],
            ['code' => 'CN-AST-004', 'name' => 'AC Split 1.5 PK', 'cat' => 'Elektronik', 'loc' => 'Ruang Kelas & Guru', 'cond' => Asset::CONDITION_MINOR_DAMAGE, 'qty' => 18, 'cost' => 72000000, 'pic' => 'Heri Susanto, A.Md.'],
            ['code' => 'CN-AST-005', 'name' => 'Printer Epson EcoTank L5290', 'cat' => 'Elektronik', 'loc' => 'Kantor Tata Usaha', 'cond' => Asset::CONDITION_GOOD, 'qty' => 3, 'cost' => 13500000, 'pic' => 'Rizki Pratama, S.Kom.'],
            ['code' => 'CN-AST-006', 'name' => 'Mikroskop Binokuler Lab IPA', 'cat' => 'Laboratorium', 'loc' => 'Lab IPA', 'cond' => Asset::CONDITION_GOOD, 'qty' => 10, 'cost' => 28000000, 'pic' => 'Taufik Hidayat, S.Si.'],
        ];
        foreach ($assetSpecs as $aIdx => $as) {
            $asset = Asset::withoutSchoolScope()->updateOrCreate(
                ['school_id' => $school->id, 'asset_code' => $as['code']],
                [
                    'unit_id' => $unitMain->id,
                    'name' => $as['name'],
                    'category' => $as['cat'],
                    'location' => $as['loc'],
                    'condition' => $as['cond'],
                    'quantity' => $as['qty'],
                    'person_in_charge' => $as['pic'],
                    'acquired_at' => now()->subMonths(6 + $aIdx * 2)->toDateString(),
                    'acquisition_cost' => $as['cost'],
                ]
            );
            if ($aIdx < 3) {
                AssetLog::withoutSchoolScope()->updateOrCreate(
                    ['school_id' => $school->id, 'asset_id' => $asset->id, 'log_type' => AssetLog::TYPE_MAINTENANCE, 'log_date' => now()->subDays(10 + $aIdx)->toDateString()],
                    ['from_location' => $asset->location, 'cost' => 350000, 'performed_by' => 'Teknisi Sekolah', 'notes' => 'Pengecekan dan perawatan rutin semester ganjil.']
                );
            }
        }

        // 16. Info Lomba & Beasiswa
        Opportunity::query()->updateOrCreate(
            ['school_id' => $school->id, 'title' => 'Olimpiade Sains Nasional (OSN) SMP 2027'],
            [
                'is_global' => false,
                'type' => Opportunity::TYPE_COMPETITION,
                'organizer' => 'Puspresnas Kemendikdasmen',
                'level' => 'nasional',
                'target_levels' => 'Kelas 7–9',
                'deadline_date' => now()->addMonths(2)->toDateString(),
                'registration_url' => 'https://pusatprestasinasional.kemdikbud.go.id',
                'summary' => 'Seleksi internal cabang Matematika, IPA, dan IPS tingkat sekolah.',
                'status' => Opportunity::STATUS_PUBLISHED,
                'created_by' => $adminUser->id,
            ]
        );
        Opportunity::query()->updateOrCreate(
            ['school_id' => $school->id, 'title' => 'Beasiswa Prestasi Yayasan Cendekia 2027'],
            [
                'is_global' => false,
                'type' => Opportunity::TYPE_SCHOLARSHIP,
                'organizer' => 'Yayasan Pendidikan Cendekia Nusantara',
                'level' => 'sekolah',
                'target_levels' => 'Kelas 7–9',
                'deadline_date' => now()->addDays(35)->toDateString(),
                'summary' => 'Potongan SPP hingga 100% selama 1 tahun bagi siswa berprestasi akademik & non-akademik.',
                'status' => Opportunity::STATUS_PUBLISHED,
                'created_by' => $adminUser->id,
            ]
        );
    }

    private function generateSchoolAssets(School $school): void
    {
        if (! extension_loaded('gd')) {
            return;
        }

        $disk = Storage::disk('public');

        // 1. Logo Kiri — Emblem Sekolah (SMP Cendekia Nusantara)
        $logoPath = "school-logos/{$school->id}/logo-smp-cendekia.png";
        $img = imagecreatetruecolor(240, 240);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        $trans = imagecolorallocatealpha($img, 0, 0, 0, 127);
        imagefill($img, 0, 0, $trans);
        imagealphablending($img, true);

        $navy = imagecolorallocate($img, 11, 31, 58);
        $blue = imagecolorallocate($img, 29, 78, 216);
        $teal = imagecolorallocate($img, 13, 148, 136);
        $gold = imagecolorallocate($img, 217, 160, 42);
        $white = imagecolorallocate($img, 255, 255, 255);

        imagefilledellipse($img, 120, 120, 224, 224, $navy);
        imagefilledellipse($img, 120, 120, 206, 206, $gold);
        imagefilledellipse($img, 120, 120, 194, 194, $blue);
        imagefilledellipse($img, 120, 120, 150, 150, $teal);
        imagefilledellipse($img, 120, 120, 138, 138, $white);

        // Open book icon
        $bookLeft = [78, 108, 120, 116, 120, 152, 78, 144];
        $bookRight = [162, 108, 120, 116, 120, 152, 162, 144];
        imagefilledpolygon($img, $bookLeft, $navy);
        imagefilledpolygon($img, $bookRight, $blue);
        imagefilledellipse($img, 120, 82, 24, 24, $gold);
        imagestring($img, 5, 96, 160, 'SMP CN', $navy);

        ob_start();
        imagepng($img);
        $disk->put($logoPath, (string) ob_get_clean());
        imagedestroy($img);

        // 2. Logo Kanan — Emblem Yayasan
        $logo2Path = "school-logos/{$school->id}/logo-yayasan.png";
        $img2 = imagecreatetruecolor(240, 240);
        imagealphablending($img2, false);
        imagesavealpha($img2, true);
        imagefill($img2, 0, 0, imagecolorallocatealpha($img2, 0, 0, 0, 127));
        imagealphablending($img2, true);

        $tDark = imagecolorallocate($img2, 15, 118, 110);
        $tLight = imagecolorallocate($img2, 20, 184, 166);
        $g2 = imagecolorallocate($img2, 217, 160, 42);
        $w2 = imagecolorallocate($img2, 255, 255, 255);
        $n2 = imagecolorallocate($img2, 11, 31, 58);

        imagefilledpolygon($img2, [120, 18, 216, 68, 194, 178, 120, 222, 46, 178, 24, 68], $tDark);
        imagefilledpolygon($img2, [120, 30, 204, 74, 184, 170, 120, 210, 56, 170, 36, 74], $g2);
        imagefilledpolygon($img2, [120, 40, 194, 80, 176, 162, 120, 200, 64, 162, 46, 80], $w2);
        imagefilledellipse($img2, 120, 108, 66, 66, $tLight);
        imagefilledellipse($img2, 120, 108, 52, 52, $w2);
        imagestring($img2, 5, 102, 100, 'YPCN', $n2);
        imagestring($img2, 3, 94, 152, 'BANDUNG', $tDark);

        ob_start();
        imagepng($img2);
        $disk->put($logo2Path, (string) ob_get_clean());
        imagedestroy($img2);

        // 3. Tanda Tangan / Paraf Digital Kepsek (transparent PNG)
        $sigPath = "school-signatures/{$school->id}/ttd-kepsek.png";
        $sig = imagecreatetruecolor(380, 140);
        imagealphablending($sig, false);
        imagesavealpha($sig, true);
        imagefill($sig, 0, 0, imagecolorallocatealpha($sig, 0, 0, 0, 127));
        imagealphablending($sig, true);

        $ink = imagecolorallocate($sig, 18, 42, 110);
        imagesetthickness($sig, 4);

        $points = [
            [40, 108], [62, 60], [82, 28], [86, 48], [68, 92], [108, 56],
            [128, 34], [116, 88], [148, 62], [168, 76], [186, 48], [202, 82],
            [228, 54], [244, 72], [268, 58], [286, 70], [312, 62],
        ];
        for ($i = 0; $i < count($points) - 1; $i++) {
            imageline($sig, $points[$i][0], $points[$i][1], $points[$i + 1][0], $points[$i + 1][1], $ink);
        }
        // Flourish underline
        imagesetthickness($sig, 3);
        imageline($sig, 46, 114, 336, 98, $ink);
        imageline($sig, 90, 124, 275, 112, $ink);

        ob_start();
        imagepng($sig);
        $disk->put($sigPath, (string) ob_get_clean());
        imagedestroy($sig);

        // 4. Stempel Resmi Sekolah (circular purple-blue transparent PNG)
        $stampPath = "school-stamps/{$school->id}/stempel-smp.png";
        $stp = imagecreatetruecolor(220, 220);
        imagealphablending($stp, false);
        imagesavealpha($stp, true);
        imagefill($stp, 0, 0, imagecolorallocatealpha($stp, 0, 0, 0, 127));
        imagealphablending($stp, true);

        $stColor = imagecolorallocatealpha($stp, 42, 58, 168, 15);
        imagesetthickness($stp, 5);
        imageellipse($stp, 110, 110, 200, 200, $stColor);
        imagesetthickness($stp, 2);
        imageellipse($stp, 110, 110, 186, 186, $stColor);
        imageellipse($stp, 110, 110, 124, 124, $stColor);
        imageline($stp, 38, 96, 182, 96, $stColor);
        imageline($stp, 38, 126, 182, 126, $stColor);
        imagestring($stp, 3, 62, 54, 'YAYASAN YPCN', $stColor);
        imagestring($stp, 4, 58, 102, 'SMP CENDEKIA', $stColor);
        imagestring($stp, 3, 66, 148, 'KOTA BANDUNG', $stColor);
        imagestring($stp, 2, 74, 166, 'NUSANTARA', $stColor);

        ob_start();
        imagepng($stp);
        $disk->put($stampPath, (string) ob_get_clean());
        imagedestroy($stp);

        $school->update([
            'logo_path' => $logoPath,
            'logo_secondary_path' => $logo2Path,
            'signature_path' => $sigPath,
            'stamp_path' => $stampPath,
        ]);
    }
}
