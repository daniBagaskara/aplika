<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Identitas & Metadata SEO Publik Aplika
    |--------------------------------------------------------------------------
    */
    'site_name' => env('APLIKA_SITE_NAME', 'Aplika'),
    'site_url' => rtrim((string) (env('APLIKA_PUBLIC_URL') ?: 'https://aplika-indonesia.web.id'), '/'),
    'meta_title' => env('APLIKA_META_TITLE', 'Aplika — Portal Sekolah & Aplikasi Administrasi Sekolah Digital'),
    'meta_description' => env(
        'APLIKA_META_DESCRIPTION',
        'Aplika adalah portal sekolah dan ERP administrasi digital untuk PAUD, TK, SD, SMP, SMA/SMK, dan yayasan. Kelola PPDB online, absensi QR, e-raport, SPP, surat dinas, dan portal siswa dalam satu aplikasi.'
    ),
    'meta_keywords' => env(
        'APLIKA_META_KEYWORDS',
        'aplika, portal sekolah, aplikasi sekolah, aplikasi administrasi sekolah, ERP sekolah, PPDB online, absensi QR siswa, e-raport, aplikasi SPP, portal siswa, sistem informasi manajemen sekolah'
    ),

    /*
    |--------------------------------------------------------------------------
    | Kontak Resmi & CTA WhatsApp
    |--------------------------------------------------------------------------
    */
    'whatsapp_number' => preg_replace('/\D+/', '', (string) env('APLIKA_WHATSAPP_NUMBER', '6288980043860')),
    'whatsapp_display' => env('APLIKA_WHATSAPP_DISPLAY', '+62 889-8004-3860'),
    'contact_email' => env('APLIKA_CONTACT_EMAIL', ''),

    /*
    |--------------------------------------------------------------------------
    | Verifikasi Search Engine & Analitik
    |--------------------------------------------------------------------------
    */
    'google_site_verification' => env('APLIKA_GOOGLE_VERIFICATION', ''),
    'ga_measurement_id' => env('APLIKA_GA_MEASUREMENT_ID', ''),
];
