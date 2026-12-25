@extends('layouts.app')

@section('title', 'Panduan & Bantuan')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Panduan cepat langkah demi langkah untuk Admin/TU, Guru, Bendahara, dan Siswa.</div>
    @if(auth()->user()->isSchoolAdmin())
        <a href="{{ route('school.setup.index') }}" class="btn btn-sm btn-aplika-primary">
            <i class="bi bi-magic me-1"></i> Buka Setup Cepat 1-Klik
        </a>
    @endif
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card card-aplika h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="aplika-section-title"><i class="bi bi-1-circle me-1 text-aplika-primary"></i> Urutan Setup Sekolah Baru (Admin / TU)</h2>
                <span class="plan-tag">~5 menit</span>
            </div>
            <div class="aplika-list-divider">
                <div class="aplika-list-row">
                    <div class="fw-semibold small">1. Jalankan Setup Cepat 1-Klik</div>
                    <div class="text-meta">Pilih jenjang (SD/SMP/SMA/SMK) dan jumlah rombel. Otomatis membuat Semester, Libur Nasional, Mata Pelajaran, Kelas, Jenis SPP, dan Template Raport.</div>
                </div>
                <div class="aplika-list-row">
                    <div class="fw-semibold small">2. Lengkapi Profil &amp; Jam Sekolah</div>
                    <div class="text-meta">Unggah logo kop surat, TTD &amp; stempel, atur jam masuk/pulang siswa &amp; guru, serta aktifkan Anti-Titip-Absen (opsional) di menu <em>Profil &amp; Jam Sekolah</em>.</div>
                </div>
                <div class="aplika-list-row">
                    <div class="fw-semibold small">3. Masukkan Data Guru &amp; Tautkan Akun</div>
                    <div class="text-meta">Tambah guru di menu <em>Guru &amp; Staf</em> lalu buat/tautkan akun loginnya. Setelah itu tentukan <strong>Wali Kelas</strong> pada masing-masing rombel di <em>Kelas / Rombel</em>.</div>
                </div>
                <div class="aplika-list-row">
                    <div class="fw-semibold small">4. Impor Excel Siswa &amp; Buat Akun Massal</div>
                    <div class="text-meta">Unduh template Excel di menu <em>Data Siswa &rarr; Impor</em>, unggah seluruh siswa sekaligus, lalu buat akun portal siswa massal di menu <em>Akun Siswa</em>.</div>
                </div>
                <div class="aplika-list-row">
                    <div class="fw-semibold small">5. Siap Jalan Harian!</div>
                    <div class="text-meta">Mulai scan absensi di <em>Absensi &amp; QR &rarr; Scanner QR</em>, terima pengajuan izin di <em>Perizinan</em>, dan kelola SPP di <em>Keuangan &amp; SPP</em>. Gunakan <kbd class="aplika-kbd">Ctrl+K</kbd> kapan saja untuk lompat cepat ke menu mana pun.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-aplika h-100">
            <div class="card-header">
                <h2 class="aplika-section-title"><i class="bi bi-qr-code-scan me-1 text-aplika-primary"></i> Panduan Absensi QR &amp; Anti-Titip-Absen</h2>
            </div>
            <div class="aplika-list-divider">
                <div class="aplika-list-row">
                    <div class="fw-semibold small">Cara Pasang di HP Android / iOS (PWA — Tanpa Play Store)</div>
                    <div class="text-meta">Buka alamat Aplika di Chrome (Android) atau Safari (iOS), lalu klik tombol <strong>Pasang App</strong> di pojok kanan atas (atau <em>Share &rarr; Add to Home Screen</em> di iPhone).</div>
                </div>
                <div class="aplika-list-row">
                    <div class="fw-semibold small">Mode Scanner (Kamera HP/Laptop vs USB 2D Scanner)</div>
                    <div class="text-meta">Petugas gerbang/guru piket cukup buka <em>Absensi &amp; QR &rarr; Scanner QR</em>. Pilih <strong>Kamera</strong> (gratis, langsung pakai kamera HP/webcam) atau <strong>USB/Bluetooth Scanner</strong> (colok alat 2D imager, langsung scan otomatis tanpa setting driver).</div>
                </div>
                <div class="aplika-list-row">
                    <div class="fw-semibold small">Mencegah Titip Absen</div>
                    <div class="text-meta">QR otomatis berganti setiap 30 detik dan langsung hangus setelah 1× scan. Untuk keamanan ekstra, aktifkan <strong>Kunci 1 HP (Device Binding)</strong> dan/atau <strong>Geo-Fencing GPS</strong> di <em>Profil &amp; Jam Sekolah</em>. Jika siswa ganti HP, klik <strong>Reset HP</strong> di menu <em>Akun Siswa</em>.</div>
                </div>
                <div class="aplika-list-row">
                    <div class="fw-semibold small">Alur Perizinan &amp; Hari Libur</div>
                    <div class="text-meta">Siswa mengajukan Sakit/Izin/Terlambat/Keluar Kelas dari Portal Siswa &rarr; disetujui oleh <strong>Wali Kelas</strong> (atau Admin/Kepsek). Guru mengajukan Sakit/Izin/Dinas Luar &rarr; disetujui oleh <strong>Kepsek/Admin</strong>. Begitu disetujui, absensi terisi otomatis dengan melewati hari libur sekolah.</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card card-aplika">
    <div class="card-header">
        <h2 class="aplika-section-title"><i class="bi bi-people me-1 text-aplika-primary"></i> Ringkasan Tugas per Peran</h2>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6 col-xl-3">
                <div class="p-3 rounded-3 bg-light h-100">
                    <div class="fw-semibold mb-1"><i class="bi bi-shield-check text-aplika-primary me-1"></i> Admin Sekolah / TU</div>
                    <div class="text-meta">Setup cepat awal, master data (kelas, mapel, guru, siswa), kalender libur, PPDB, surat-menyurat, ujian &amp; kartu, serta reset sandi / reset HP.</div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="p-3 rounded-3 bg-light h-100">
                    <div class="fw-semibold mb-1"><i class="bi bi-person-workspace text-aplika-primary me-1"></i> Guru &amp; Wali Kelas</div>
                    <div class="text-meta">Scan QR pribadi saat masuk/pulang, pantau jadwal mengajar, scan QR siswa (piket), setujui izin siswa kelas wali, input nilai &amp; catatan raport.</div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="p-3 rounded-3 bg-light h-100">
                    <div class="fw-semibold mb-1"><i class="bi bi-wallet2 text-aplika-primary me-1"></i> Bendahara</div>
                    <div class="text-meta">Kelola jenis biaya SPP, buat tagihan massal, catat pembayaran, cetak kwitansi &amp; invoice PDF ber-QR verifikasi, serta ekspor laporan tunggakan.</div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="p-3 rounded-3 bg-light h-100">
                    <div class="fw-semibold mb-1"><i class="bi bi-mortarboard text-aplika-primary me-1"></i> Siswa (Portal Siswa)</div>
                    <div class="text-meta">Tampilkan QR Absensi dinamis, pantau laporan kehadiran, ajukan izin/sakit beserta foto bukti, lihat jadwal, nilai, raport PDF, kartu ujian, dan tagihan SPP.</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
