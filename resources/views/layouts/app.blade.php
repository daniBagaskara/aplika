<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — Aplika</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('assets/images/aplika-logo.jpg') }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}?v=2">
    <meta name="theme-color" content="#0D9488">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Aplika">
    <link rel="apple-touch-icon" href="{{ asset('assets/images/icon-maskable-192.png') }}?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/datatables/dataTables.bootstrap5.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/select2/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/select2/select2-bootstrap-5-theme.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/aplika.css') }}?v={{ filemtime(public_path('assets/css/aplika.css')) }}">
    @stack('styles')
</head>
<body>
@php
    /** @var \App\Models\User|null $authUser */
    $authUser = auth()->user();
    /** @var \App\Models\School|null $activeSchool */
    $activeSchool = ($authUser && ! $authUser->isSuperAdmin()) ? $authUser->school?->loadMissing('plan') : null;
    $activePlan = $activeSchool?->plan;
    $hasStudentPortal = $activePlan?->allowsStudentPortal() ?? false;
    $userInitials = $authUser
        ? collect(explode(' ', trim($authUser->name)))->filter()->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('')
        : 'AP';
@endphp

<div class="aplika-backdrop" id="aplikaBackdrop"></div>

<div class="aplika-wrapper">
    <aside class="aplika-sidebar" id="aplikaSidebar">
        <a href="{{ $authUser?->isSuperAdmin() ? route('super-admin.dashboard') : route('dashboard') }}" class="aplika-brand">
            <span class="aplika-brand-mark"><img src="{{ asset('assets/images/aplika-logo.jpg') }}" alt="Aplika"></span>
            <div>
                <div class="aplika-brand-title">Aplika</div>
                <span class="aplika-brand-subtitle">
                    {{ $authUser?->isSuperAdmin() ? 'Pusat' : 'Portal Sekolah' }}
                </span>
            </div>
        </a>

        @if($authUser?->isSuperAdmin())
            <div class="aplika-nav-section">Pusat</div>
            <ul class="aplika-nav">
                <li class="aplika-nav-item">
                    <a href="{{ route('super-admin.dashboard') }}" class="aplika-nav-link {{ request()->routeIs('super-admin.dashboard') ? 'active' : '' }}">
                        <span class="aplika-nav-label"><i class="bi bi-grid"></i><span>Dashboard</span></span>
                    </a>
                </li>
                <li class="aplika-nav-item">
                    <a href="{{ route('super-admin.schools.index') }}" class="aplika-nav-link {{ request()->routeIs('super-admin.schools.*') ? 'active' : '' }}">
                        <span class="aplika-nav-label"><i class="bi bi-buildings"></i><span>Sekolah</span></span>
                    </a>
                </li>
                <li class="aplika-nav-item">
                    <a href="{{ route('super-admin.plans.index') }}" class="aplika-nav-link {{ request()->routeIs('super-admin.plans.*') ? 'active' : '' }}">
                        <span class="aplika-nav-label"><i class="bi bi-sliders"></i><span>Paket</span></span>
                    </a>
                </li>
                <li class="aplika-nav-item">
                    <a href="{{ route('super-admin.invoices.index') }}" class="aplika-nav-link {{ request()->routeIs('super-admin.invoices.*') ? 'active' : '' }}">
                        <span class="aplika-nav-label"><i class="bi bi-receipt"></i><span>Tagihan</span></span>
                    </a>
                </li>
                <li class="aplika-nav-item">
                    <a href="{{ route('super-admin.opportunities.index') }}" class="aplika-nav-link {{ request()->routeIs('super-admin.opportunities.*') ? 'active' : '' }}">
                        <span class="aplika-nav-label"><i class="bi bi-trophy"></i><span>Lomba &amp; Beasiswa</span></span>
                    </a>
                </li>
            </ul>
        @elseif($authUser && $activeSchool)
            @if(! $activeSchool->isOperationalAccessAllowed())
                <div class="aplika-nav-section">Langganan</div>
                <ul class="aplika-nav">
                    <li class="aplika-nav-item">
                        <a href="{{ route('subscription.locked') }}" class="aplika-nav-link active">
                            <span class="aplika-nav-label"><i class="bi bi-lock"></i><span>Perpanjangan</span></span>
                        </a>
                    </li>
                </ul>
            @else
                @php
                    $isMasterRoute = request()->routeIs(
                        'school.settings.*',
                        'school.terms.*',
                        'school.calendar.*',
                        'school.classes.*',
                        'school.class-categories.*',
                        'school.subjects.*',
                        'school.report-templates.*',
                        'school.letters.*',
                        'school.letter-templates.*',
                        'school.inventory.*',
                        'school.units.*',
                        'school.users.*',
                        'school.billing.*'
                    );
                @endphp

                <div class="aplika-nav-section">Operasional Harian</div>
                <ul class="aplika-nav">
                    <li class="aplika-nav-item">
                        <a href="{{ route('dashboard') }}" class="aplika-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" data-keywords="beranda ringkasan home utama">
                            <span class="aplika-nav-label"><i class="bi bi-grid"></i><span>Dashboard</span></span>
                        </a>
                    </li>
                    @if($authUser->isSchoolAdmin())
                        <li class="aplika-nav-item">
                            <a href="{{ route('school.setup.index') }}" class="aplika-nav-link {{ request()->routeIs('school.setup.*') ? 'active' : '' }}" data-keywords="setup cepat onboarding awal wizard generate 1 klik">
                                <span class="aplika-nav-label"><i class="bi bi-magic"></i><span>Setup Cepat</span></span>
                                <span class="tag-tier-nav">1-Klik</span>
                            </a>
                        </li>
                    @endif
                    @if($authUser->hasRole('school_admin', 'principal', 'teacher'))
                        <li class="aplika-nav-item">
                            <a href="{{ route('school.attendance.index') }}" class="aplika-nav-link {{ request()->routeIs('school.attendance.*') ? 'active' : '' }}" data-keywords="absen kehadiran qr scanner kiosk rekap siswa guru">
                                <span class="aplika-nav-label"><i class="bi bi-calendar2-check"></i><span>Absensi &amp; QR</span></span>
                            </a>
                        </li>
                        <li class="aplika-nav-item">
                            <a href="{{ route('school.leaves.index') }}" class="aplika-nav-link {{ request()->routeIs('school.leaves.*') ? 'active' : '' }}" data-keywords="izin sakit dinas terlambat approval wali kelas cuti">
                                <span class="aplika-nav-label"><i class="bi bi-envelope-paper"></i><span>Perizinan</span></span>
                            </a>
                        </li>
                    @endif
                    @if($authUser->hasRole('school_admin', 'treasurer', 'principal'))
                        <li class="aplika-nav-item">
                            <a href="{{ route('school.finance.index') }}" class="aplika-nav-link {{ request()->routeIs('school.finance.*') ? 'active' : '' }}" data-keywords="keuangan spp tagihan bayar kwitansi tunggakan invoice">
                                <span class="aplika-nav-label"><i class="bi bi-wallet2"></i><span>Keuangan &amp; SPP</span></span>
                            </a>
                        </li>
                    @endif
                </ul>

                <button type="button" class="aplika-nav-toggle" data-bs-toggle="collapse" data-bs-target="#navGroupAcademic" aria-expanded="true">
                    <span>Akademik &amp; Kesiswaan</span>
                    <i class="bi bi-chevron-down"></i>
                </button>
                <div class="collapse show" id="navGroupAcademic">
                    <ul class="aplika-nav">
                        @if($authUser->hasRole('school_admin', 'principal', 'teacher'))
                            <li class="aplika-nav-item">
                                <a href="{{ route('school.students.index') }}" class="aplika-nav-link {{ request()->routeIs('school.students.*') ? 'active' : '' }}" data-keywords="murid peserta didik impor excel kenaikan kelas alumni">
                                    <span class="aplika-nav-label"><i class="bi bi-mortarboard"></i><span>Data Siswa</span></span>
                                </a>
                            </li>
                        @endif
                        @if($authUser->isSchoolAdmin())
                            <li class="aplika-nav-item">
                                <a href="{{ route('school.student-accounts.index') }}" class="aplika-nav-link {{ request()->routeIs('school.student-accounts.*') ? 'active' : '' }} {{ ! $hasStudentPortal ? 'locked' : '' }}" data-keywords="akun login portal siswa reset password reset hp perangkat">
                                    <span class="aplika-nav-label"><i class="bi bi-person-badge"></i><span>Akun Siswa</span></span>
                                    @unless($hasStudentPortal)
                                        <span class="tag-tier-nav">Pro</span>
                                    @endunless
                                </a>
                            </li>
                        @endif
                        @if($authUser->hasRole('school_admin', 'principal'))
                            <li class="aplika-nav-item">
                                <a href="{{ route('school.teachers.index') }}" class="aplika-nav-link {{ request()->routeIs('school.teachers.*') ? 'active' : '' }}" data-keywords="guru staf pendidik nip nuptk reset hp akun guru">
                                    <span class="aplika-nav-label"><i class="bi bi-person-workspace"></i><span>Guru &amp; Staf</span></span>
                                </a>
                            </li>
                        @endif
                        @if($authUser->hasRole('school_admin', 'principal', 'teacher'))
                            <li class="aplika-nav-item">
                                <a href="{{ route('school.schedules.index') }}" class="aplika-nav-link {{ request()->routeIs('school.schedules.*') ? 'active' : '' }}" data-keywords="jadwal pelajaran mengajar jam">
                                    <span class="aplika-nav-label"><i class="bi bi-clock"></i><span>Jadwal</span></span>
                                </a>
                            </li>
                            <li class="aplika-nav-item">
                                <a href="{{ route('school.grades.index') }}" class="aplika-nav-link {{ request()->routeIs('school.grades.*') ? 'active' : '' }}" data-keywords="nilai tugas uts uas kkm">
                                    <span class="aplika-nav-label"><i class="bi bi-bar-chart"></i><span>Nilai</span></span>
                                </a>
                            </li>
                            <li class="aplika-nav-item">
                                <a href="{{ route('school.reports.index') }}" class="aplika-nav-link {{ request()->routeIs('school.reports.*') ? 'active' : '' }}" data-keywords="raport rapor pdf cetak">
                                    <span class="aplika-nav-label"><i class="bi bi-file-earmark-check"></i><span>Raport</span></span>
                                </a>
                            </li>
                            <li class="aplika-nav-item">
                                <a href="{{ route('school.exams.index') }}" class="aplika-nav-link {{ request()->routeIs('school.exams.*') ? 'active' : '' }}" data-keywords="ujian kartu peserta ruang sesi pengawas">
                                    <span class="aplika-nav-label"><i class="bi bi-card-heading"></i><span>Ujian &amp; Kartu</span></span>
                                </a>
                            </li>
                        @endif
                        @if($authUser->hasRole('school_admin', 'principal'))
                            <li class="aplika-nav-item">
                                <a href="{{ route('school.ppdb.index') }}" class="aplika-nav-link {{ request()->routeIs('school.ppdb.*') ? 'active' : '' }}" data-keywords="ppdb pendaftaran siswa baru gelombang">
                                    <span class="aplika-nav-label"><i class="bi bi-person-plus"></i><span>PPDB</span></span>
                                </a>
                            </li>
                        @endif
                        @if($authUser->hasRole('school_admin', 'principal', 'teacher'))
                            <li class="aplika-nav-item">
                                <a href="{{ route('school.opportunities.index') }}" class="aplika-nav-link {{ request()->routeIs('school.opportunities.*') ? 'active' : '' }}" data-keywords="lomba beasiswa informasi prestasi">
                                    <span class="aplika-nav-label"><i class="bi bi-trophy"></i><span>Lomba &amp; Beasiswa</span></span>
                                </a>
                            </li>
                        @endif
                    </ul>
                </div>

                <button type="button" class="aplika-nav-toggle" data-bs-toggle="collapse" data-bs-target="#navGroupMaster" aria-expanded="{{ $isMasterRoute ? 'true' : 'false' }}">
                    <span>Master Data &amp; Pengaturan</span>
                    <i class="bi bi-chevron-down"></i>
                </button>
                <div class="collapse {{ $isMasterRoute ? 'show' : '' }}" id="navGroupMaster">
                    <ul class="aplika-nav">
                        @if($authUser->isSchoolAdmin())
                            <li class="aplika-nav-item">
                                <a href="{{ route('school.settings.edit') }}" class="aplika-nav-link {{ request()->routeIs('school.settings.*') ? 'active' : '' }}" data-keywords="profil sekolah kop surat logo jam masuk pulang gps geofence device lock anti titip absen">
                                    <span class="aplika-nav-label"><i class="bi bi-gear"></i><span>Profil &amp; Jam Sekolah</span></span>
                                </a>
                            </li>
                        @endif
                        @if($authUser->hasRole('school_admin', 'principal'))
                            <li class="aplika-nav-item">
                                <a href="{{ route('school.terms.index') }}" class="aplika-nav-link {{ request()->routeIs('school.terms.*') ? 'active' : '' }}" data-keywords="semester tahun ajaran ganjil genap">
                                    <span class="aplika-nav-label"><i class="bi bi-calendar3"></i><span>Semester</span></span>
                                </a>
                            </li>
                        @endif
                        @if($authUser->hasRole('school_admin', 'principal', 'teacher'))
                            <li class="aplika-nav-item">
                                <a href="{{ route('school.calendar.index') }}" class="aplika-nav-link {{ request()->routeIs('school.calendar.*') ? 'active' : '' }}" data-keywords="kalender pendidikan libur nasional tanggal merah hari efektif">
                                    <span class="aplika-nav-label"><i class="bi bi-calendar-event"></i><span>Kalender Pendidikan</span></span>
                                </a>
                            </li>
                            <li class="aplika-nav-item">
                                <a href="{{ route('school.classes.index') }}" class="aplika-nav-link {{ request()->routeIs('school.classes.*') ? 'active' : '' }}" data-keywords="kelas rombel wali kelas">
                                    <span class="aplika-nav-label"><i class="bi bi-collection"></i><span>Kelas / Rombel</span></span>
                                </a>
                            </li>
                        @endif
                        @if($authUser->hasRole('school_admin', 'principal'))
                            <li class="aplika-nav-item">
                                <a href="{{ route('school.class-categories.index') }}" class="aplika-nav-link {{ request()->routeIs('school.class-categories.*') ? 'active' : '' }}" data-keywords="kategori kelas jurusan program">
                                    <span class="aplika-nav-label"><i class="bi bi-tags"></i><span>Kategori Kelas</span></span>
                                </a>
                            </li>
                        @endif
                        @if($authUser->hasRole('school_admin', 'principal', 'teacher'))
                            <li class="aplika-nav-item">
                                <a href="{{ route('school.subjects.index') }}" class="aplika-nav-link {{ request()->routeIs('school.subjects.*') ? 'active' : '' }}" data-keywords="mata pelajaran mapel kkm">
                                    <span class="aplika-nav-label"><i class="bi bi-book"></i><span>Mata Pelajaran</span></span>
                                </a>
                            </li>
                        @endif
                        @if($authUser->hasRole('school_admin', 'principal'))
                            <li class="aplika-nav-item">
                                <a href="{{ route('school.report-templates.index') }}" class="aplika-nav-link {{ request()->routeIs('school.report-templates.*') ? 'active' : '' }}" data-keywords="template raport kurikulum merdeka k13">
                                    <span class="aplika-nav-label"><i class="bi bi-layout-text-window"></i><span>Template Raport</span></span>
                                </a>
                            </li>
                            <li class="aplika-nav-item">
                                <a href="{{ route('school.letters.index') }}" class="aplika-nav-link {{ request()->routeIs('school.letters.*') || request()->routeIs('school.letter-templates.*') ? 'active' : '' }}" data-keywords="surat menyurat keterangan tugas pengantar">
                                    <span class="aplika-nav-label"><i class="bi bi-envelope"></i><span>Surat</span></span>
                                </a>
                            </li>
                            <li class="aplika-nav-item">
                                <a href="{{ route('school.inventory.index') }}" class="aplika-nav-link {{ request()->routeIs('school.inventory.*') ? 'active' : '' }}" data-keywords="inventaris aset barang sarana">
                                    <span class="aplika-nav-label"><i class="bi bi-box-seam"></i><span>Inventaris</span></span>
                                </a>
                            </li>
                            <li class="aplika-nav-item">
                                <a href="{{ route('school.units.index') }}" class="aplika-nav-link {{ request()->routeIs('school.units.*') ? 'active' : '' }}" data-keywords="multi unit jenjang yayasan">
                                    <span class="aplika-nav-label"><i class="bi bi-diagram-3"></i><span>Multi-Unit</span></span>
                                </a>
                            </li>
                        @endif
                        @if($authUser->isSchoolAdmin())
                            <li class="aplika-nav-item">
                                <a href="{{ route('school.users.index') }}" class="aplika-nav-link {{ request()->routeIs('school.users.*') ? 'active' : '' }}" data-keywords="akun staf admin bendahara kepala sekolah user">
                                    <span class="aplika-nav-label"><i class="bi bi-people"></i><span>Akun Staf</span></span>
                                </a>
                            </li>
                            <li class="aplika-nav-item">
                                <a href="{{ route('school.billing.index') }}" class="aplika-nav-link {{ request()->routeIs('school.billing.*') ? 'active' : '' }}" data-keywords="tagihan aplika langganan invoice paket">
                                    <span class="aplika-nav-label"><i class="bi bi-receipt"></i><span>Tagihan Aplika</span></span>
                                </a>
                            </li>
                        @endif
                    </ul>
                </div>

                <div class="aplika-nav-section">Bantuan</div>
                <ul class="aplika-nav">
                    <li class="aplika-nav-item">
                        <a href="{{ route('school.help.index') }}" class="aplika-nav-link {{ request()->routeIs('school.help.*') ? 'active' : '' }}" data-keywords="bantuan panduan tutorial faq cara pakai help">
                            <span class="aplika-nav-label"><i class="bi bi-question-circle"></i><span>Panduan &amp; Bantuan</span></span>
                        </a>
                    </li>
                </ul>
            @endif
        @endif

        <div class="aplika-sidebar-footer">
            @if($activeSchool && $activePlan)
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="fw-semibold text-white">{{ $activePlan->name }}</span>
                    <span class="tabular-nums">{{ $activeSchool->active_academic_year }}</span>
                </div>
                <div class="opacity-75">
                    @if($activeSchool->effectiveExpiresAt())
                        s/d <span class="tabular-nums">{{ $activeSchool->effectiveExpiresAt()->format('d M Y') }}</span>
                    @else
                        {{ $activeSchool->status->label() }}
                    @endif
                </div>
            @else
                <div class="fw-semibold text-white">Aplika</div>
                <div class="opacity-75">Portal Sekolah</div>
            @endif
        </div>
    </aside>

    <div class="aplika-main">
        <header class="aplika-topbar">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <button type="button" class="btn btn-sm btn-aplika-secondary d-lg-none flex-shrink-0" id="aplikaSidebarToggle" aria-label="Menu">
                    <i class="bi bi-list"></i>
                </button>
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <span class="aplika-topbar-title text-truncate">@yield('title', 'Dashboard')</span>
                    @if($activeSchool)
                        <span class="aplika-topbar-meta d-none d-sm-inline text-truncate">{{ $activeSchool->name }}</span>
                    @endif
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-aplika-secondary d-flex align-items-center gap-2" id="aplikaQuickSearchBtn" title="Cari menu cepat (Ctrl+K)">
                    <i class="bi bi-search"></i>
                    <span class="d-none d-md-inline">Cari menu...</span>
                    <kbd class="d-none d-lg-inline aplika-kbd">Ctrl+K</kbd>
                </button>
                <button type="button" class="btn btn-sm btn-aplika-secondary d-none js-pwa-install-btn" title="Pasang Aplika di perangkat">
                    <i class="bi bi-download me-1"></i><span class="d-none d-sm-inline">Pasang App</span>
                </button>
                @if($activeSchool)
                    <span class="plan-tag d-none d-md-inline-block">{{ $activePlan?->name ?? '-' }}</span>
                @endif

                @if($authUser)
                    <div class="dropdown">
                        <button class="btn btn-sm btn-aplika-secondary dropdown-toggle d-flex align-items-center gap-2 py-1 px-2"
                                type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="aplika-user-avatar">{{ $userInitials }}</span>
                            <span class="fw-medium d-none d-sm-inline">{{ $authUser->name }}</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li class="px-3 py-2 small text-muted border-bottom">
                                <div class="fw-semibold text-dark">{{ $authUser->name }}</div>
                                <div>{{ $authUser->role->label() }}</div>
                            </li>
                            <li>
                                <a href="{{ route('profile.show') }}" class="dropdown-item py-2">
                                    <i class="bi bi-person-gear me-2"></i>Profil saya
                                </a>
                            </li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li>
                                <form action="{{ route('logout') }}" method="POST" class="m-0">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger fw-medium py-2">
                                        <i class="bi bi-box-arrow-right me-2"></i>Keluar
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @endif
            </div>
        </header>

        <main class="aplika-content">
            @if(session('success'))
                <div class="alert-aplika alert-aplika-success alert-dismissible fade show" role="alert">
                    <div><i class="bi bi-check-circle me-2"></i>{{ session('success') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert-aplika alert-aplika-danger alert-dismissible fade show" role="alert">
                    <div><i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @if($errors->any() && ! session('error'))
                <div class="alert-aplika alert-aplika-danger" role="alert">
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<div class="modal fade" id="aplikaQuickSearchModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg overflow-hidden">
            <div class="p-3 border-bottom d-flex align-items-center gap-2">
                <i class="bi bi-search text-muted"></i>
                <input type="text" id="aplikaQuickSearchInput" class="form-control form-control-sm border-0 shadow-none p-0" placeholder="Ketik nama menu (mis. scanner, libur, spp, raport, setup)..." autocomplete="off">
                <kbd class="aplika-kbd">Esc</kbd>
            </div>
            <div id="aplikaQuickSearchResults" class="list-group list-group-flush" style="max-height: 340px; overflow-y: auto;"></div>
        </div>
    </div>
</div>

<script src="{{ asset('assets/vendor/jquery/jquery-3.7.1.min.js') }}"></script>
<script src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('assets/vendor/datatables/dataTables.min.js') }}"></script>
<script src="{{ asset('assets/vendor/datatables/dataTables.bootstrap5.min.js') }}"></script>
<script src="{{ asset('assets/vendor/select2/select2.min.js') }}"></script>
<script src="{{ asset('assets/js/aplika.js') }}?v={{ filemtime(public_path('assets/js/aplika.js')) }}"></script>
@stack('scripts')
</body>
</html>
