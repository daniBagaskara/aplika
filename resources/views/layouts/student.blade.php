<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Portal Siswa') — Aplika</title>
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
    <link rel="stylesheet" href="{{ asset('assets/css/aplika.css') }}?v={{ filemtime(public_path('assets/css/aplika.css')) }}">
    @stack('styles')
</head>
<body class="is-student-portal">
@php
    $authUser = auth()->user();
    $school = $authUser?->school;
    $userInitials = $authUser
        ? collect(explode(' ', trim($authUser->name)))->filter()->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('')
        : 'SW';
@endphp

<div class="aplika-backdrop" id="aplikaBackdrop"></div>

<div class="aplika-wrapper">
    <aside class="aplika-sidebar" id="aplikaSidebar">
        <a href="{{ route('student.dashboard') }}" class="aplika-brand">
            <span class="aplika-brand-mark"><img src="{{ asset('assets/images/aplika-logo.jpg') }}" alt="Aplika"></span>
            <div>
                <div class="aplika-brand-title">Portal Siswa</div>
                <span class="aplika-brand-subtitle text-truncate">{{ $school?->name ?? 'Aplika' }}</span>
            </div>
        </a>

        <div class="aplika-nav-section">Akademik</div>
        <ul class="aplika-nav">
            <li class="aplika-nav-item">
                <a href="{{ route('student.dashboard') }}" class="aplika-nav-link {{ request()->routeIs('student.dashboard') ? 'active' : '' }}">
                    <span class="aplika-nav-label"><i class="bi bi-house"></i><span>Beranda</span></span>
                </a>
            </li>
            <li class="aplika-nav-item">
                <a href="{{ route('student.attendance') }}" class="aplika-nav-link {{ request()->routeIs('student.attendance*') ? 'active' : '' }}">
                    <span class="aplika-nav-label"><i class="bi bi-qr-code"></i><span>Absensi &amp; Izin</span></span>
                </a>
            </li>
            <li class="aplika-nav-item">
                <a href="{{ route('student.schedules') }}" class="aplika-nav-link {{ request()->routeIs('student.schedules') ? 'active' : '' }}">
                    <span class="aplika-nav-label"><i class="bi bi-clock"></i><span>Jadwal</span></span>
                </a>
            </li>
            <li class="aplika-nav-item">
                <a href="{{ route('student.grades') }}" class="aplika-nav-link {{ request()->routeIs('student.grades') ? 'active' : '' }}">
                    <span class="aplika-nav-label"><i class="bi bi-bar-chart"></i><span>Rekap Nilai</span></span>
                </a>
            </li>
            <li class="aplika-nav-item">
                <a href="{{ route('student.exams') }}" class="aplika-nav-link {{ request()->routeIs('student.exams') ? 'active' : '' }}">
                    <span class="aplika-nav-label"><i class="bi bi-card-heading"></i><span>Kartu Ujian</span></span>
                </a>
            </li>
        </ul>

        <div class="aplika-nav-section">Lainnya</div>
        <ul class="aplika-nav">
            <li class="aplika-nav-item">
                <a href="{{ route('student.opportunities') }}" class="aplika-nav-link {{ request()->routeIs('student.opportunities') ? 'active' : '' }}">
                    <span class="aplika-nav-label"><i class="bi bi-trophy"></i><span>Lomba &amp; Beasiswa</span></span>
                </a>
            </li>
            <li class="aplika-nav-item">
                <a href="{{ route('student.bills') }}" class="aplika-nav-link {{ request()->routeIs('student.bills') ? 'active' : '' }}">
                    <span class="aplika-nav-label"><i class="bi bi-wallet2"></i><span>Tagihan SPP</span></span>
                </a>
            </li>
            <li class="aplika-nav-item">
                <a href="{{ route('student.profile') }}" class="aplika-nav-link {{ request()->routeIs('student.profile') ? 'active' : '' }}">
                    <span class="aplika-nav-label"><i class="bi bi-person"></i><span>Profil</span></span>
                </a>
            </li>
        </ul>

        <div class="aplika-sidebar-footer">
            <form action="{{ route('logout') }}" method="POST" class="m-0">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-light w-100 opacity-75">
                    <i class="bi bi-box-arrow-right me-1"></i> Keluar
                </button>
            </form>
        </div>
    </aside>

    <div class="aplika-main">
        <header class="aplika-topbar">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <button type="button" class="btn btn-sm btn-aplika-secondary d-lg-none flex-shrink-0" id="aplikaSidebarToggle" aria-label="Menu">
                    <i class="bi bi-list"></i>
                </button>
                <span class="aplika-topbar-title text-truncate">@yield('title', 'Beranda')</span>
            </div>

            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-aplika-secondary d-none js-pwa-install-btn" title="Pasang Aplika di HP">
                    <i class="bi bi-download me-1"></i><span class="d-none d-sm-inline">Pasang App</span>
                </button>
                <div class="dropdown">
                <button class="btn btn-sm btn-aplika-secondary dropdown-toggle d-flex align-items-center gap-2 py-1 px-2"
                        type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="aplika-user-avatar">{{ $userInitials }}</span>
                    <span class="fw-medium d-none d-sm-inline">{{ $authUser?->name }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li><a class="dropdown-item py-2" href="{{ route('student.profile') }}"><i class="bi bi-person me-2"></i>Profil</a></li>
                    <li><a class="dropdown-item py-2" href="{{ route('student.bills') }}"><i class="bi bi-wallet2 me-2"></i>Tagihan SPP</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form action="{{ route('logout') }}" method="POST" class="m-0">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger py-2"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button>
                        </form>
                    </li>
                </ul>
                </div>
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

            @yield('content')
        </main>
    </div>
</div>

<nav class="student-bottom-nav" aria-label="Navigasi siswa">
    <a href="{{ route('student.dashboard') }}" class="{{ request()->routeIs('student.dashboard') ? 'active' : '' }}">
        <i class="bi bi-house"></i><span>Beranda</span>
    </a>
    <a href="{{ route('student.attendance') }}" class="{{ request()->routeIs('student.attendance*') ? 'active' : '' }}">
        <i class="bi bi-qr-code"></i><span>Absensi</span>
    </a>
    <a href="{{ route('student.schedules') }}" class="{{ request()->routeIs('student.schedules') ? 'active' : '' }}">
        <i class="bi bi-clock"></i><span>Jadwal</span>
    </a>
    <a href="{{ route('student.grades') }}" class="{{ request()->routeIs('student.grades') ? 'active' : '' }}">
        <i class="bi bi-bar-chart"></i><span>Nilai</span>
    </a>
    <a href="{{ route('student.exams') }}" class="{{ request()->routeIs('student.exams') ? 'active' : '' }}">
        <i class="bi bi-card-heading"></i><span>Ujian</span>
    </a>
</nav>

<script src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('assets/js/aplika.js') }}?v={{ filemtime(public_path('assets/js/aplika.js')) }}"></script>
@stack('scripts')
</body>
</html>
