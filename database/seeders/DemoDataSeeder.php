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
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PlanSeeder::class,
            SuperAdminSeeder::class,
        ]);

        $basic = Plan::query()->where('code', Plan::CODE_BASIC)->firstOrFail();
        $pro = Plan::query()->where('code', Plan::CODE_PRO)->firstOrFail();
        $premium = Plan::query()->where('code', Plan::CODE_PREMIUM)->firstOrFail();

        $schoolsSpec = [
            [
                'npsn_or_code' => '20260001',
                'name' => 'SDIT Harapan Bangsa',
                'email' => 'tatausaha@sdit-harapan.sch.id',
                'phone' => '021-88901234',
                'address' => 'Jl. Pendidikan No. 12, Bekasi Selatan',
                'active_academic_year' => '2026/2027',
                'plan_id' => $pro->id,
                'status' => SchoolStatus::Active,
                'trial_ends_at' => null,
                'subscription_ends_at' => now()->addMonths(5),
                'classes' => [
                    ['name' => '1A', 'level' => '1'],
                    ['name' => '2A', 'level' => '2'],
                    ['name' => '3A', 'level' => '3'],
                ],
                'student_count' => 24,
                'users' => [
                    ['name' => 'Rina Kartika', 'email' => 'admin@sdit-harapan.sch.id', 'role' => UserRole::SchoolAdmin],
                    ['name' => 'Hendra Wijaya', 'email' => 'bendahara@sdit-harapan.sch.id', 'role' => UserRole::Treasurer],
                    ['name' => 'Drs. Ahmad Fauzi', 'email' => 'kepsek@sdit-harapan.sch.id', 'role' => UserRole::Principal],
                    ['name' => 'Siti Nurhaliza', 'email' => 'guru@sdit-harapan.sch.id', 'role' => UserRole::Teacher],
                ],
                'invoices' => [
                    [
                        'invoice_number' => 'INV-DEMO-0001',
                        'plan_id' => $pro->id,
                        'billing_cycle' => BillingCycle::Semester,
                        'amount' => $pro->semester_price,
                        'status' => InvoiceStatus::Paid,
                        'period_start' => now()->subMonth()->toDateString(),
                        'period_end' => now()->addMonths(5)->toDateString(),
                        'paid_at' => now()->subMonth(),
                        'notes' => 'Pembayaran langganan Pro 1 Semester (Demo)',
                    ],
                    [
                        'invoice_number' => 'INV-DEMO-0002',
                        'plan_id' => $pro->id,
                        'billing_cycle' => BillingCycle::Monthly,
                        'amount' => $pro->monthly_price,
                        'status' => InvoiceStatus::Unpaid,
                        'period_start' => now()->addMonths(5)->toDateString(),
                        'period_end' => now()->addMonths(6)->toDateString(),
                        'paid_at' => null,
                        'notes' => 'Tagihan perpanjangan bulan berikutnya (Demo)',
                    ],
                ],
            ],
            [
                'npsn_or_code' => '20260002',
                'name' => 'PAUD / TK Tunas Cendekia',
                'email' => 'info@tktunas.sch.id',
                'phone' => '0812-3456-7890',
                'address' => 'Jl. Melati Raya No. 8, Sleman, Yogyakarta',
                'active_academic_year' => '2026/2027',
                'plan_id' => $basic->id,
                'status' => SchoolStatus::Trial,
                'trial_ends_at' => now()->addDays(10),
                'subscription_ends_at' => null,
                'classes' => [
                    ['name' => 'TK A Bintang', 'level' => 'TK A'],
                    ['name' => 'TK B Pelangi', 'level' => 'TK B'],
                ],
                'student_count' => 16,
                'users' => [
                    ['name' => 'Dewi Lestari', 'email' => 'admin@tktunas.sch.id', 'role' => UserRole::SchoolAdmin],
                    ['name' => 'Sri Wahyuni', 'email' => 'kepsek@tktunas.sch.id', 'role' => UserRole::Principal],
                ],
                'invoices' => [],
            ],
            [
                'npsn_or_code' => '20260003',
                'name' => 'SMP Nusantara Mandiri',
                'email' => 'office@smpnusantara.sch.id',
                'phone' => '022-7204567',
                'address' => 'Jl. Asia Afrika No. 105, Bandung',
                'active_academic_year' => '2026/2027',
                'plan_id' => $premium->id,
                'status' => SchoolStatus::Active,
                'trial_ends_at' => null,
                'subscription_ends_at' => now()->addMonths(10),
                'classes' => [
                    ['name' => '7 Unggulan', 'level' => '7'],
                    ['name' => '8 Unggulan', 'level' => '8'],
                    ['name' => '9 Unggulan', 'level' => '9'],
                ],
                'student_count' => 38,
                'users' => [
                    ['name' => 'Budi Santoso', 'email' => 'admin@smpnusantara.sch.id', 'role' => UserRole::SchoolAdmin],
                    ['name' => 'Nadia Putri', 'email' => 'bendahara@smpnusantara.sch.id', 'role' => UserRole::Treasurer],
                    ['name' => 'H. Ridwan Kamiluddin', 'email' => 'kepsek@smpnusantara.sch.id', 'role' => UserRole::Principal],
                    ['name' => 'Fajar Ramadhan', 'email' => 'guru@smpnusantara.sch.id', 'role' => UserRole::Teacher],
                ],
                'invoices' => [
                    [
                        'invoice_number' => 'INV-DEMO-0003',
                        'plan_id' => $premium->id,
                        'billing_cycle' => BillingCycle::Annual,
                        'amount' => $premium->annual_price,
                        'status' => InvoiceStatus::Paid,
                        'period_start' => now()->subMonths(2)->toDateString(),
                        'period_end' => now()->addMonths(10)->toDateString(),
                        'paid_at' => now()->subMonths(2),
                        'notes' => 'Langganan Tahunan Paket Premium (Demo)',
                    ],
                ],
            ],
            [
                'npsn_or_code' => '20260004',
                'name' => 'SD Karya Mulia',
                'email' => 'tu@sdkaryamulia.sch.id',
                'phone' => '031-5551234',
                'address' => 'Jl. Diponegoro No. 45, Surabaya',
                'active_academic_year' => '2026/2027',
                'plan_id' => $basic->id,
                'status' => SchoolStatus::Expired,
                'trial_ends_at' => null,
                'subscription_ends_at' => now()->subDays(4),
                'classes' => [
                    ['name' => '1B', 'level' => '1'],
                ],
                'student_count' => 10,
                'users' => [
                    ['name' => 'Agus Setiawan', 'email' => 'admin@sdkaryamulia.sch.id', 'role' => UserRole::SchoolAdmin],
                ],
                'invoices' => [
                    [
                        'invoice_number' => 'INV-DEMO-0004',
                        'plan_id' => $basic->id,
                        'billing_cycle' => BillingCycle::Monthly,
                        'amount' => $basic->monthly_price,
                        'status' => InvoiceStatus::Unpaid,
                        'period_start' => now()->toDateString(),
                        'period_end' => now()->addMonth()->toDateString(),
                        'paid_at' => null,
                        'notes' => 'Menunggu konfirmasi transfer perpanjangan (Demo)',
                    ],
                ],
            ],
            [
                'npsn_or_code' => '20260005',
                'name' => 'TK Pelita Kasih',
                'email' => 'admin@tkpelitakasih.sch.id',
                'phone' => '061-4567890',
                'address' => 'Jl. Sudirman No. 22, Medan',
                'active_academic_year' => '2026/2027',
                'plan_id' => $pro->id,
                'status' => SchoolStatus::Suspended,
                'trial_ends_at' => null,
                'subscription_ends_at' => now()->subDays(12),
                'classes' => [
                    ['name' => 'Kelompok Bermain', 'level' => 'KB'],
                ],
                'student_count' => 8,
                'users' => [
                    ['name' => 'Maria Magdalena', 'email' => 'admin@tkpelitakasih.sch.id', 'role' => UserRole::SchoolAdmin],
                ],
                'invoices' => [],
            ],
        ];

        $sampleFirstNames = ['Ahmad', 'Aisyah', 'Bima', 'Citra', 'Daffa', 'Eka', 'Farhan', 'Gita', 'Hana', 'Ilham', 'Jihan', 'Keysha', 'Luthfi', 'Maya', 'Naufal', 'Putri', 'Qori', 'Rafi', 'Salma', 'Tariq'];
        $sampleLastNames = ['Pratama', 'Rahmawati', 'Saputra', 'Wijaya', 'Hidayat', 'Kusuma', 'Permata', 'Nugroho', 'Sari', 'Fauzan'];

        foreach ($schoolsSpec as $spec) {
            $school = School::query()->updateOrCreate(
                ['npsn_or_code' => $spec['npsn_or_code']],
                [
                    'name' => $spec['name'],
                    'email' => $spec['email'],
                    'phone' => $spec['phone'],
                    'address' => $spec['address'],
                    'active_academic_year' => $spec['active_academic_year'],
                    'letterhead_title' => strtoupper($spec['name']),
                    'letterhead_subtitle' => $spec['address'],
                    'signatory_name' => $spec['users'][2]['name'] ?? ($spec['users'][0]['name'] ?? 'Kepala Sekolah'),
                    'signatory_title' => 'Kepala Sekolah',
                    'ppdb_open' => true,
                    'ppdb_wave_label' => 'Gelombang Umum',
                    'plan_id' => $spec['plan_id'],
                    'status' => $spec['status'],
                    'trial_ends_at' => $spec['trial_ends_at'],
                    'subscription_ends_at' => $spec['subscription_ends_at'],
                ]
            );

            $classIds = [];
            foreach ($spec['classes'] as $classSpec) {
                $class = AcademicClass::withoutSchoolScope()->updateOrCreate(
                    [
                        'school_id' => $school->id,
                        'name' => $classSpec['name'],
                        'academic_year' => $school->active_academic_year,
                    ],
                    [
                        'level' => $classSpec['level'],
                    ]
                );
                $classIds[] = $class->id;
            }

            foreach ($spec['users'] as $userSpec) {
                User::withoutSchoolScope()->updateOrCreate(
                    ['email' => $userSpec['email']],
                    [
                        'school_id' => $school->id,
                        'name' => $userSpec['name'],
                        'password' => 'password123',
                        'role' => $userSpec['role'],
                        'is_active' => true,
                    ]
                );
            }

            for ($i = 1; $i <= $spec['student_count']; $i++) {
                $nis = $spec['npsn_or_code'].'-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT);
                $first = $sampleFirstNames[($i + $school->id) % count($sampleFirstNames)];
                $last = $sampleLastNames[($i * 2 + $school->id) % count($sampleLastNames)];
                $classId = $classIds[($i - 1) % count($classIds)] ?? null;

                Student::withoutSchoolScope()->updateOrCreate(
                    [
                        'school_id' => $school->id,
                        'nis' => $nis,
                    ],
                    [
                        'class_id' => $classId,
                        'nisn' => '00'.str_pad((string) ($school->id * 1000 + $i), 8, '0', STR_PAD_LEFT),
                        'full_name' => "{$first} {$last}",
                        'gender' => $i % 2 === 0 ? 'P' : 'L',
                        'birth_place' => 'Indonesia',
                        'birth_date' => now()->subYears(8 + ($i % 5))->subDays($i * 7)->toDateString(),
                        'parent_name' => "Bpk/Ibu {$last}",
                        'parent_phone' => '0812'.str_pad((string) ($school->id * 10000 + $i), 8, '0', STR_PAD_LEFT),
                        'address' => $spec['address'],
                        'status' => 'active',
                    ]
                );
            }

            foreach ($spec['invoices'] as $invSpec) {
                Invoice::withoutSchoolScope()->updateOrCreate(
                    ['invoice_number' => $invSpec['invoice_number']],
                    [
                        'school_id' => $school->id,
                        'plan_id' => $invSpec['plan_id'],
                        'billing_cycle' => $invSpec['billing_cycle'],
                        'amount' => $invSpec['amount'],
                        'status' => $invSpec['status'],
                        'period_start' => $invSpec['period_start'],
                        'period_end' => $invSpec['period_end'],
                        'paid_at' => $invSpec['paid_at'],
                        'notes' => $invSpec['notes'],
                    ]
                );
            }

            foreach (['Guru Kelas', 'Guru Matematika', 'Staf Tata Usaha'] as $idx => $pos) {
                $teacherName = $sampleFirstNames[($idx + $school->id + 3) % count($sampleFirstNames)].' '.$sampleLastNames[($idx + $school->id) % count($sampleLastNames)];
                Teacher::withoutSchoolScope()->updateOrCreate(
                    [
                        'school_id' => $school->id,
                        'full_name' => $teacherName,
                    ],
                    [
                        'nip_or_nuptk' => '19850'.str_pad((string) ($school->id * 100 + $idx + 1), 6, '0', STR_PAD_LEFT),
                        'phone' => '0813'.str_pad((string) ($school->id * 10000 + $idx + 1), 8, '0', STR_PAD_LEFT),
                        'position' => $pos,
                        'status' => 'active',
                    ]
                );
            }

            foreach ([
                ['suffix' => '0001', 'name' => 'Raka Pratama', 'gender' => 'L', 'doc' => PpdbApplicant::DOCUMENT_VERIFIED, 'pay' => PpdbApplicant::PAYMENT_PAID, 'adm' => PpdbApplicant::ADMISSION_ACCEPTED],
                ['suffix' => '0002', 'name' => 'Zahra Aulia', 'gender' => 'P', 'doc' => PpdbApplicant::DOCUMENT_PENDING, 'pay' => PpdbApplicant::PAYMENT_UNPAID, 'adm' => PpdbApplicant::ADMISSION_PENDING],
            ] as $pIdx => $ppdbSpec) {
                PpdbApplicant::withoutSchoolScope()->updateOrCreate(
                    [
                        'school_id' => $school->id,
                        'registration_code' => 'PPDB-'.now()->format('Y').'-'.$ppdbSpec['suffix'],
                    ],
                    [
                        'full_name' => $ppdbSpec['name'],
                        'birth_date' => now()->subYears(7)->toDateString(),
                        'gender' => $ppdbSpec['gender'],
                        'parent_name' => 'Orang Tua '.$ppdbSpec['name'],
                        'parent_phone' => '0815'.str_pad((string) ($school->id * 100 + $pIdx + 1), 8, '0', STR_PAD_LEFT),
                        'address' => $spec['address'],
                        'wave_or_track' => 'Gelombang Umum',
                        'document_status' => $ppdbSpec['doc'],
                        'payment_status' => $ppdbSpec['pay'],
                        'admission_status' => $ppdbSpec['adm'],
                    ]
                );
            }

            $firstStudent = Student::withoutSchoolScope()->where('school_id', $school->id)->first();
            Letter::withoutSchoolScope()->updateOrCreate(
                [
                    'school_id' => $school->id,
                    'letter_number' => '001/SK/XII/'.now()->format('Y'),
                ],
                [
                    'letter_type' => Letter::TYPE_TEMPLATE_BASED,
                    'letter_date' => now()->toDateString(),
                    'subject' => 'Surat Keterangan Aktif Siswa',
                    'recipient_or_sender' => $firstStudent?->full_name ?? 'Wali Murid',
                    'student_id' => $firstStudent?->id,
                    'body_or_file' => 'Yang bertanda tangan di bawah ini Kepala '.$school->name.' menerangkan bahwa siswa tersebut di atas benar-benar tercatat sebagai peserta didik aktif pada Tahun Ajaran '.$school->active_academic_year.'.',
                    'template_key' => 'active_student',
                    'signatory_name' => $school->signatory_name,
                    'signatory_title' => $school->signatory_title ?? 'Kepala Sekolah',
                ]
            );

            // Demo absensi harian siswa (semua paket mendukung absensi harian)
            $schoolStudents = Student::withoutSchoolScope()->where('school_id', $school->id)->orderBy('id')->get();
            $attStatuses = [
                Attendance::STATUS_PRESENT,
                Attendance::STATUS_PRESENT,
                Attendance::STATUS_PRESENT,
                Attendance::STATUS_LATE,
                Attendance::STATUS_SICK,
                Attendance::STATUS_PERMISSION,
            ];

            foreach ($schoolStudents->take(10) as $sIdx => $st) {
                Attendance::withoutSchoolScope()->updateOrCreate(
                    [
                        'school_id' => $school->id,
                        'attendance_date' => now()->toDateString(),
                        'target_type' => Attendance::TARGET_STUDENT,
                        'student_id' => $st->id,
                    ],
                    [
                        'class_id' => $st->class_id,
                        'status' => $attStatuses[$sIdx % count($attStatuses)],
                    ]
                );
            }

            // Demo Keuangan/SPP & Inventaris khusus paket Pro & Premium
            if (in_array($spec['plan_id'], [$pro->id, $premium->id], true)) {
                $sppFee = FeeType::withoutSchoolScope()->updateOrCreate(
                    [
                        'school_id' => $school->id,
                        'name' => 'SPP Bulanan',
                    ],
                    [
                        'category' => FeeType::CATEGORY_MONTHLY,
                        'default_amount' => 350000,
                        'is_active' => true,
                    ]
                );

                FeeType::withoutSchoolScope()->updateOrCreate(
                    [
                        'school_id' => $school->id,
                        'name' => 'Uang Kegiatan Tahunan',
                    ],
                    [
                        'category' => FeeType::CATEGORY_ANNUAL,
                        'default_amount' => 600000,
                        'is_active' => true,
                    ]
                );

                $treasurer = User::withoutSchoolScope()->where('school_id', $school->id)->first();
                $curYear = (int) now()->year;
                $curMonth = (int) now()->month;

                foreach ($schoolStudents->take(8) as $bIdx => $st) {
                    $billNumber = 'TAG-DEMO-'.$school->id.'-'.str_pad((string) ($bIdx + 1), 3, '0', STR_PAD_LEFT);
                    $status = $bIdx < 4
                        ? StudentBill::STATUS_PAID
                        : ($bIdx < 6 ? StudentBill::STATUS_PARTIAL : StudentBill::STATUS_UNPAID);
                    $paidAmount = match ($status) {
                        StudentBill::STATUS_PAID => 350000,
                        StudentBill::STATUS_PARTIAL => 150000,
                        default => 0,
                    };

                    $bill = StudentBill::withoutSchoolScope()->updateOrCreate(
                        [
                            'school_id' => $school->id,
                            'bill_number' => $billNumber,
                        ],
                        [
                            'student_id' => $st->id,
                            'fee_type_id' => $sppFee->id,
                            'period_month' => $curMonth,
                            'period_year' => $curYear,
                            'period_label' => now()->format('m/Y'),
                            'due_date' => now()->endOfMonth()->toDateString(),
                            'amount' => 350000,
                            'discount_amount' => 0,
                            'paid_amount' => $paidAmount,
                            'status' => $status,
                        ]
                    );

                    if ($paidAmount > 0) {
                        Payment::withoutSchoolScope()->updateOrCreate(
                            [
                                'school_id' => $school->id,
                                'receipt_number' => 'KWT-DEMO-'.$school->id.'-'.str_pad((string) ($bIdx + 1), 3, '0', STR_PAD_LEFT),
                            ],
                            [
                                'student_bill_id' => $bill->id,
                                'payment_date' => now()->subDays($bIdx)->toDateString(),
                                'amount' => $paidAmount,
                                'payment_method' => $bIdx % 2 === 0 ? Payment::METHOD_TRANSFER : Payment::METHOD_CASH,
                                'received_by' => $treasurer?->id,
                                'notes' => 'Pembayaran SPP (Demo)',
                            ]
                        );
                    }
                }

                $schoolTeachers = Teacher::withoutSchoolScope()->where('school_id', $school->id)->get();
                foreach ($schoolTeachers as $tIdx => $tch) {
                    Attendance::withoutSchoolScope()->updateOrCreate(
                        [
                            'school_id' => $school->id,
                            'attendance_date' => now()->toDateString(),
                            'target_type' => Attendance::TARGET_TEACHER,
                            'teacher_id' => $tch->id,
                        ],
                        [
                            'status' => $tIdx === 0 ? Attendance::STATUS_PRESENT : Attendance::STATUS_PRESENT,
                        ]
                    );
                }

                foreach ([
                    ['code' => 'AST-001', 'name' => 'Proyektor Epson EB-X500', 'category' => 'Elektronik', 'location' => 'Ruang Kelas 1A', 'condition' => Asset::CONDITION_GOOD, 'qty' => 2, 'pic' => 'Rina Kartika'],
                    ['code' => 'AST-002', 'name' => 'Meja & Kursi Siswa', 'category' => 'Mebel', 'location' => 'Ruang Kelas 2A', 'condition' => Asset::CONDITION_GOOD, 'qty' => 30, 'pic' => 'Siti Nurhaliza'],
                    ['code' => 'AST-003', 'name' => 'Printer Administrasi TU', 'category' => 'Elektronik', 'location' => 'Kantor Tata Usaha', 'condition' => Asset::CONDITION_MINOR_DAMAGE, 'qty' => 1, 'pic' => 'Hendra Wijaya'],
                ] as $assetSpec) {
                    Asset::withoutSchoolScope()->updateOrCreate(
                        [
                            'school_id' => $school->id,
                            'asset_code' => $assetSpec['code'],
                        ],
                        [
                            'name' => $assetSpec['name'],
                            'category' => $assetSpec['category'],
                            'location' => $assetSpec['location'],
                            'condition' => $assetSpec['condition'],
                            'quantity' => $assetSpec['qty'],
                            'person_in_charge' => $assetSpec['pic'],
                            'acquired_at' => now()->subMonths(8)->toDateString(),
                            'acquisition_cost' => 2500000,
                        ]
                    );
                }
            }

            // Demo Fitur Premium khusus paket Premium
            if ($spec['plan_id'] === $premium->id) {
                $unitSmp = SchoolUnit::withoutSchoolScope()->updateOrCreate(
                    ['school_id' => $school->id, 'code' => 'UNIT-SMP'],
                    ['name' => 'Unit SMP Nusantara', 'level' => 'SMP', 'head_name' => 'H. Ridwan Kamiluddin', 'address' => $spec['address'], 'is_active' => true]
                );
                SchoolUnit::withoutSchoolScope()->updateOrCreate(
                    ['school_id' => $school->id, 'code' => 'UNIT-SD'],
                    ['name' => 'Unit SD Nusantara', 'level' => 'SD', 'head_name' => 'Budi Santoso', 'address' => $spec['address'], 'is_active' => true]
                );

                AcademicClass::withoutSchoolScope()
                    ->where('school_id', $school->id)
                    ->whereNull('unit_id')
                    ->update(['unit_id' => $unitSmp->id]);
                Student::withoutSchoolScope()
                    ->where('school_id', $school->id)
                    ->whereNull('unit_id')
                    ->update(['unit_id' => $unitSmp->id]);
                Asset::withoutSchoolScope()
                    ->where('school_id', $school->id)
                    ->whereNull('unit_id')
                    ->update(['unit_id' => $unitSmp->id]);

                LetterTemplate::withoutSchoolScope()->updateOrCreate(
                    ['school_id' => $school->id, 'code' => 'TPL-BEASISWA'],
                    [
                        'name' => 'Surat Rekomendasi Beasiswa',
                        'default_subject' => 'Rekomendasi Penerima Beasiswa Prestasi',
                        'body_template' => "Yang bertanda tangan di bawah ini {signatory_title} {school_name} merekomendasikan peserta didik:\n\nNama : {student_name}\nNIS  : {student_nis}\nKelas: {student_class}\n\nUntuk mengikuti seleksi beasiswa prestasi Tahun Ajaran {academic_year}.",
                        'is_active' => true,
                    ]
                );

                $wave1 = PpdbWave::withoutSchoolScope()->updateOrCreate(
                    ['school_id' => $school->id, 'name' => 'Gelombang 1 - Jalur Prestasi'],
                    ['track' => 'Prestasi', 'quota' => 40, 'start_date' => now()->subDays(15)->toDateString(), 'end_date' => now()->addDays(15)->toDateString(), 'is_active' => true]
                );
                PpdbWave::withoutSchoolScope()->updateOrCreate(
                    ['school_id' => $school->id, 'name' => 'Gelombang 2 - Jalur Reguler'],
                    ['track' => 'Reguler', 'quota' => 80, 'start_date' => now()->addDays(16)->toDateString(), 'end_date' => now()->addDays(45)->toDateString(), 'is_active' => true]
                );

                PpdbApplicant::withoutSchoolScope()
                    ->where('school_id', $school->id)
                    ->whereNull('ppdb_wave_id')
                    ->update(['ppdb_wave_id' => $wave1->id, 'wave_or_track' => $wave1->name]);

                $firstAsset = Asset::withoutSchoolScope()->where('school_id', $school->id)->first();
                if ($firstAsset) {
                    AssetLog::withoutSchoolScope()->updateOrCreate(
                        [
                            'school_id' => $school->id,
                            'asset_id' => $firstAsset->id,
                            'log_type' => AssetLog::TYPE_MAINTENANCE,
                            'log_date' => now()->subDays(5)->toDateString(),
                        ],
                        [
                            'from_location' => $firstAsset->location,
                            'cost' => 250000,
                            'performed_by' => 'Teknisi Internal',
                            'notes' => 'Pembersihan filter dan kalibrasi proyektor berkala (Demo).',
                        ]
                    );
                }
            }
            // Demo ERP Akademik untuk SEMUA paket (termasuk Basic!)
            $term = AcademicTerm::withoutSchoolScope()->updateOrCreate(
                [
                    'school_id' => $school->id,
                    'academic_year' => $school->active_academic_year,
                    'semester' => AcademicTerm::SEMESTER_ODD,
                ],
                [
                    'label' => $school->active_academic_year.' · Ganjil',
                    'start_date' => now()->subMonths(3)->toDateString(),
                    'end_date' => now()->addMonths(3)->toDateString(),
                    'is_active' => true,
                ]
            );

            $catReg = ClassCategory::withoutSchoolScope()->updateOrCreate(
                ['school_id' => $school->id, 'name' => 'Reguler'],
                ['group_type' => ClassCategory::GROUP_PROGRAM, 'is_active' => true]
            );
            ClassCategory::withoutSchoolScope()->updateOrCreate(
                ['school_id' => $school->id, 'name' => 'Unggulan'],
                ['group_type' => ClassCategory::GROUP_EXCELLENCE, 'is_active' => true]
            );

            AcademicClass::withoutSchoolScope()
                ->where('school_id', $school->id)
                ->whereNull('cohort_year')
                ->update([
                    'cohort_year' => (string) now()->year,
                    'class_category_id' => $catReg->id,
                    'category' => 'Reguler',
                ]);

            Student::withoutSchoolScope()
                ->where('school_id', $school->id)
                ->whereNull('cohort_year')
                ->update(['cohort_year' => (string) now()->year]);

            $subjModels = [];
            foreach ([
                ['code' => 'MTK', 'name' => 'Matematika', 'kkm' => 75, 'order' => 1],
                ['code' => 'BIN', 'name' => 'Bahasa Indonesia', 'kkm' => 78, 'order' => 2],
                ['code' => 'BIG', 'name' => 'Bahasa Inggris', 'kkm' => 75, 'order' => 3],
                ['code' => 'IPA', 'name' => 'IPA / Sains', 'kkm' => 75, 'order' => 4],
            ] as $subjSpec) {
                $subjModels[] = Subject::withoutSchoolScope()->updateOrCreate(
                    ['school_id' => $school->id, 'code' => $subjSpec['code']],
                    [
                        'name' => $subjSpec['name'],
                        'category' => Subject::CATEGORY_CORE,
                        'kkm' => $subjSpec['kkm'],
                        'sort_order' => $subjSpec['order'],
                        'is_active' => true,
                    ]
                );
            }

            $firstClassId = $classIds[0] ?? null;
            $firstTeacher = Teacher::withoutSchoolScope()->where('school_id', $school->id)->first();
            if ($firstClassId && count($subjModels) >= 2) {
                ClassSchedule::withoutSchoolScope()->updateOrCreate(
                    [
                        'school_id' => $school->id,
                        'academic_term_id' => $term->id,
                        'class_id' => $firstClassId,
                        'day_of_week' => 1,
                        'start_time' => '07:30',
                    ],
                    [
                        'subject_id' => $subjModels[0]->id,
                        'teacher_id' => $firstTeacher?->id,
                        'end_time' => '09:00',
                        'room' => 'R.101',
                    ]
                );
                ClassSchedule::withoutSchoolScope()->updateOrCreate(
                    [
                        'school_id' => $school->id,
                        'academic_term_id' => $term->id,
                        'class_id' => $firstClassId,
                        'day_of_week' => 2,
                        'start_time' => '08:00',
                    ],
                    [
                        'subject_id' => $subjModels[1]->id,
                        'teacher_id' => $firstTeacher?->id,
                        'end_time' => '09:30',
                        'room' => 'R.101',
                    ]
                );
            }

            $tplMerdeka = ReportTemplate::withoutSchoolScope()->updateOrCreate(
                ['school_id' => $school->id, 'code' => 'RPT-MDK'],
                [
                    'name' => 'Raport Kurikulum Merdeka',
                    'curriculum' => ReportTemplate::CURRICULUM_MERDEKA,
                    'paper_size' => 'A4',
                    'layout_style' => 'modern',
                    'weight_assignment' => 30,
                    'weight_midterm' => 30,
                    'weight_final' => 40,
                    'header_text' => 'LAPORAN HASIL BELAJAR',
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
                    'header_text' => 'CAPAIAN HASIL BELAJAR',
                    'is_default' => false,
                    'is_active' => true,
                ]
            );

            $demoStudent = Student::withoutSchoolScope()->where('school_id', $school->id)->orderBy('id')->first();
            if ($demoStudent) {
                foreach ($subjModels as $idx => $sm) {
                    $score = 82 + ($idx * 3);
                    StudentGrade::withoutSchoolScope()->updateOrCreate(
                        [
                            'school_id' => $school->id,
                            'academic_term_id' => $term->id,
                            'student_id' => $demoStudent->id,
                            'subject_id' => $sm->id,
                        ],
                        [
                            'class_id' => $demoStudent->class_id,
                            'assignment_score' => $score,
                            'midterm_score' => $score - 2,
                            'final_score' => $score + 2,
                            'skill_score' => $score + 1,
                            'final_numeric' => $score,
                            'predicate' => $tplMerdeka->predicateFor($score),
                            'competency_note' => 'Menunjukkan pemahaman yang baik.',
                        ]
                    );
                }

                ReportCard::withoutSchoolScope()->updateOrCreate(
                    [
                        'school_id' => $school->id,
                        'academic_term_id' => $term->id,
                        'student_id' => $demoStudent->id,
                    ],
                    [
                        'class_id' => $demoStudent->class_id,
                        'report_template_id' => $tplMerdeka->id,
                        'status' => ReportCard::STATUS_PUBLISHED,
                        'average_score' => 86.5,
                        'class_rank' => 2,
                        'attendance_snapshot_json' => ['sick' => 1, 'permission' => 0, 'absent' => 0],
                        'homeroom_note' => 'Pertahankan semangat belajar.',
                        'published_at' => now(),
                    ]
                );

                $examEvent = ExamEvent::withoutSchoolScope()->updateOrCreate(
                    [
                        'school_id' => $school->id,
                        'academic_term_id' => $term->id,
                        'title' => 'UTS Ganjil '.$school->active_academic_year,
                    ],
                    [
                        'exam_type' => 'uts',
                        'start_date' => now()->addDays(7)->toDateString(),
                        'end_date' => now()->addDays(12)->toDateString(),
                        'is_published' => true,
                        'require_paid_bills' => false,
                    ]
                );

                if (isset($subjModels[0])) {
                    ExamSchedule::withoutSchoolScope()->updateOrCreate(
                        [
                            'school_id' => $school->id,
                            'exam_event_id' => $examEvent->id,
                            'subject_id' => $subjModels[0]->id,
                        ],
                        [
                            'exam_date' => now()->addDays(7)->toDateString(),
                            'start_time' => '08:00',
                            'end_time' => '09:30',
                            'room' => 'R. Ujian 1',
                        ]
                    );
                }

                ExamCard::withoutSchoolScope()->updateOrCreate(
                    [
                        'school_id' => $school->id,
                        'exam_event_id' => $examEvent->id,
                        'student_id' => $demoStudent->id,
                    ],
                    [
                        'participant_number' => 'UTS-'.now()->format('y').'-0001',
                        'room' => 'R. Ujian 1',
                        'seat_number' => '01',
                        'issued_at' => now(),
                    ]
                );

                // Buat 1 akun demo Portal Siswa untuk sekolah Pro & Premium
                if (in_array($spec['plan_id'], [$pro->id, $premium->id], true) && ! $demoStudent->user_id) {
                    $studentEmail = 'siswa@'.explode('@', $spec['email'])[1];
                    $studentUser = User::withoutSchoolScope()->updateOrCreate(
                        ['email' => $studentEmail],
                        [
                            'school_id' => $school->id,
                            'name' => $demoStudent->full_name,
                            'password' => 'password123',
                            'role' => UserRole::Student,
                            'is_active' => true,
                        ]
                    );
                    $demoStudent->update(['user_id' => $studentUser->id]);
                }
            }

            Opportunity::query()->updateOrCreate(
                ['school_id' => $school->id, 'title' => 'Lomba Cerdas Cermat Internal '.$school->name],
                [
                    'is_global' => false,
                    'type' => Opportunity::TYPE_COMPETITION,
                    'organizer' => $school->name,
                    'level' => 'sekolah',
                    'target_levels' => 'Semua kelas',
                    'deadline_date' => now()->addDays(20)->toDateString(),
                    'summary' => 'Seleksi perwakilan sekolah untuk ajang akademik.',
                    'status' => Opportunity::STATUS_PUBLISHED,
                ]
            );
        }

        // Info Global Lomba & Beasiswa dari Pusat (Super Admin)
        Opportunity::query()->updateOrCreate(
            ['school_id' => null, 'is_global' => true, 'title' => 'Olimpiade Sains Nasional 2027'],
            [
                'type' => Opportunity::TYPE_COMPETITION,
                'organizer' => 'Puspresnas',
                'level' => 'nasional',
                'target_levels' => 'SD / SMP / SMA',
                'deadline_date' => now()->addDays(45)->toDateString(),
                'registration_url' => 'https://pusatprestasinasional.kemdikbud.go.id',
                'summary' => 'Kompetisi sains tingkat nasional untuk pelajar berprestasi.',
                'status' => Opportunity::STATUS_PUBLISHED,
            ]
        );
        Opportunity::query()->updateOrCreate(
            ['school_id' => null, 'is_global' => true, 'title' => 'Beasiswa Prestasi Pelajar Indonesia'],
            [
                'type' => Opportunity::TYPE_SCHOLARSHIP,
                'organizer' => 'Yayasan Pendidikan Nusantara',
                'level' => 'nasional',
                'target_levels' => 'SMP / SMA / SMK',
                'deadline_date' => now()->addDays(60)->toDateString(),
                'registration_url' => 'https://example.org/beasiswa',
                'summary' => 'Bantuan biaya pendidikan bagi siswa berprestasi akademik maupun non-akademik.',
                'status' => Opportunity::STATUS_PUBLISHED,
            ]
        );
    }
}
