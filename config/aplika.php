<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Akun Awal Super Admin (Hanya digunakan oleh DatabaseSeeder)
    |--------------------------------------------------------------------------
    */
    'super_admin' => [
        'name' => env('APLIKA_SUPERADMIN_NAME', 'Super Admin Aplika'),
        'email' => env('APLIKA_SUPERADMIN_EMAIL', 'superadmin@aplika.id'),
        'password' => env('APLIKA_SUPERADMIN_PASSWORD', 'password123'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Operasional Tenant Baru
    |--------------------------------------------------------------------------
    */
    'default_trial_days' => (int) env('APLIKA_DEFAULT_TRIAL_DAYS', 14),
    'default_academic_year' => env('APLIKA_DEFAULT_ACADEMIC_YEAR', '2026/2027'),

    /*
    |--------------------------------------------------------------------------
    | Rekening Pembayaran Billing Langganan Aplika (Antar Sekolah <-> Aplika)
    |--------------------------------------------------------------------------
    */
    'billing_payment' => [
        'bank_name' => env('APLIKA_BILLING_BANK_NAME', 'BCA'),
        'account_number' => env('APLIKA_BILLING_ACCOUNT_NUMBER', ''),
        'account_holder' => env('APLIKA_BILLING_ACCOUNT_HOLDER', 'PT Aplika Teknologi Pendidikan'),
        'instructions' => env('APLIKA_BILLING_PAYMENT_INSTRUCTIONS', 'Cantumkan nomor invoice pada berita transfer, lalu konfirmasikan bukti transfer ke tim billing Aplika.'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Katalog Resmi Feature Flag Aplika ERP Sekolah
    | Seluruh layanan administrasi dibuka penuh mulai paket Basic.
    | Penguncian paket difokuskan pada Portal Siswa & kuota akun siswa.
    |--------------------------------------------------------------------------
    */
    'features' => [
        'school_profile_basic' => [
            'label' => 'Profil & Pengaturan Sekolah',
            'module' => 'Pengaturan',
            'min_plan' => 'basic',
        ],
        'letter_numbering_signatory' => [
            'label' => 'Format Nomor Surat & Penandatangan',
            'module' => 'Surat-Menyurat',
            'min_plan' => 'basic',
        ],
        'multi_unit' => [
            'label' => 'Manajemen Multi-Unit / Jenjang',
            'module' => 'Pengaturan',
            'min_plan' => 'basic',
        ],
        'ppdb_basic' => [
            'label' => 'PPDB Mandiri & Konversi Siswa',
            'module' => 'PPDB',
            'min_plan' => 'basic',
        ],
        'ppdb_verification_receipt' => [
            'label' => 'Verifikasi & Bukti Pendaftaran PDF',
            'module' => 'PPDB',
            'min_plan' => 'basic',
        ],
        'ppdb_multi_wave_stats' => [
            'label' => 'PPDB Multi-Gelombang & Statistik',
            'module' => 'PPDB',
            'min_plan' => 'basic',
        ],
        'master_data_basic' => [
            'label' => 'Data Induk Siswa, Guru, Kelas & Angkatan',
            'module' => 'Data Induk',
            'min_plan' => 'basic',
        ],
        'master_data_mutation_template' => [
            'label' => 'Impor/Ekspor Excel & Mutasi Kelas',
            'module' => 'Data Induk',
            'min_plan' => 'basic',
        ],
        'master_data_alumni_history' => [
            'label' => 'Riwayat Tahun Ajaran & Arsip Alumni',
            'module' => 'Data Induk',
            'min_plan' => 'basic',
        ],
        'letters_standard' => [
            'label' => 'Cetak Surat Otomatis PDF',
            'module' => 'Surat-Menyurat',
            'min_plan' => 'basic',
        ],
        'letters_archive' => [
            'label' => 'Arsip Surat Masuk & Keluar',
            'module' => 'Surat-Menyurat',
            'min_plan' => 'basic',
        ],
        'letters_custom_template' => [
            'label' => 'Template Surat Mandiri',
            'module' => 'Surat-Menyurat',
            'min_plan' => 'basic',
        ],
        'finance_spp' => [
            'label' => 'Keuangan, Tagihan SPP & Kwitansi',
            'module' => 'Keuangan',
            'min_plan' => 'basic',
        ],
        'finance_scholarship_advanced' => [
            'label' => 'Potongan/Beasiswa & Laporan Kas/Bank',
            'module' => 'Keuangan',
            'min_plan' => 'basic',
        ],
        'attendance_basic' => [
            'label' => 'Absensi Harian Kelas',
            'module' => 'Absensi',
            'min_plan' => 'basic',
        ],
        'attendance_teacher_recap' => [
            'label' => 'Absensi Guru & Rekap Semester',
            'module' => 'Absensi',
            'min_plan' => 'basic',
        ],
        'attendance_analytics' => [
            'label' => 'Analitik Kehadiran & Keterlambatan',
            'module' => 'Absensi',
            'min_plan' => 'basic',
        ],
        'inventory_assets' => [
            'label' => 'Inventaris & Daftar Aset',
            'module' => 'Inventaris',
            'min_plan' => 'basic',
        ],
        'inventory_maintenance_stock' => [
            'label' => 'Log Perawatan & Mutasi Aset',
            'module' => 'Inventaris',
            'min_plan' => 'basic',
        ],
        'academic_master' => [
            'label' => 'Semester, Kategori Kelas & Mata Pelajaran',
            'module' => 'Akademik',
            'min_plan' => 'basic',
        ],
        'schedules_management' => [
            'label' => 'Jadwal Pelajaran & Penugasan Guru',
            'module' => 'Akademik',
            'min_plan' => 'basic',
        ],
        'grades_report_cards' => [
            'label' => 'Nilai, Raport & Template Raport',
            'module' => 'Akademik',
            'min_plan' => 'basic',
        ],
        'exams_cards' => [
            'label' => 'Jadwal Ujian & Kartu Ujian PDF',
            'module' => 'Akademik',
            'min_plan' => 'basic',
        ],
        'opportunities_management' => [
            'label' => 'Kelola Info Lomba & Beasiswa',
            'module' => 'Kesiswaan',
            'min_plan' => 'basic',
        ],
        'student_portal' => [
            'label' => 'Portal Siswa (Jadwal, Nilai, Kartu Ujian, Lomba & Beasiswa)',
            'module' => 'Portal Siswa',
            'min_plan' => 'pro',
        ],
    ],
];
