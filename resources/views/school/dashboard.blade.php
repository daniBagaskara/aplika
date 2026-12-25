@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
    $portalEnabled = $usage['student_portal_enabled'];
    $saPct = $usage['student_accounts_max'] ? min(100, (int) round(($usage['student_accounts_used'] / $usage['student_accounts_max']) * 100)) : 0;
@endphp

<div class="aplika-action-row">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="plan-tag tabular-nums">{{ $activeTerm?->label ?? 'TA '.$school->active_academic_year }}</span>
        <span class="status-pill {{ $school->status->badgeClass() }}">
            <span class="status-dot"></span><span>{{ $school->status->label() }}</span>
        </span>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @if(auth()->user()->isSchoolAdmin())
            <a href="{{ route('school.setup.index') }}" class="btn btn-sm btn-aplika-secondary"><i class="bi bi-magic me-1"></i>Setup Cepat</a>
        @endif
        <a href="{{ route('school.attendance.scanner') }}" class="btn btn-sm btn-aplika-secondary"><i class="bi bi-qr-code-scan me-1"></i>Scanner QR</a>
        <a href="{{ route('school.students.index') }}" class="btn btn-sm btn-aplika-primary"><i class="bi bi-mortarboard me-1"></i>Siswa</a>
    </div>
</div>

@if(! empty($onboardingProgress) && ! $onboardingProgress['is_complete'])
    <div class="card card-aplika mb-4" id="onboardingChecklistCard" data-school-id="{{ $school->id }}">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-rocket-takeoff text-aplika-primary"></i>
                <h2 class="aplika-section-title mb-0">Langkah Cepat Persiapan Sekolah</h2>
                <span class="plan-tag tabular-nums">{{ $onboardingProgress['completed'] }}/{{ $onboardingProgress['total'] }} ({{ $onboardingProgress['percent'] }}%)</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('school.setup.index') }}" class="btn btn-sm btn-aplika-primary">
                    <i class="bi bi-magic me-1"></i> Setup 1-Klik
                </a>
                <button type="button" class="btn btn-sm btn-aplika-secondary" id="dismissOnboardingCard" title="Sembunyikan sementara">
                    Sembunyikan
                </button>
            </div>
        </div>
        <div class="card-body py-3">
            <div class="quota-progress mb-3" style="height: 6px;">
                <div class="quota-progress-bar" style="width: {{ $onboardingProgress['percent'] }}%;"></div>
            </div>
            <div class="row g-2">
                @foreach($onboardingProgress['steps'] as $step)
                    <div class="col-md-6 col-xl-4">
                        <a href="{{ $step['url'] }}" class="d-flex align-items-start gap-2 p-2 rounded-3 border text-decoration-none {{ $step['done'] ? 'bg-light text-muted' : 'bg-white text-dark' }}">
                            <i class="bi {{ $step['done'] ? 'bi-check-circle-fill text-success' : 'bi-circle text-aplika-primary' }} mt-1 flex-shrink-0"></i>
                            <div class="min-w-0">
                                <div class="small fw-semibold {{ $step['done'] ? 'text-decoration-line-through' : '' }}">{{ $step['title'] }}</div>
                                <div class="text-meta">{{ $step['count_label'] }}</div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-mortarboard"></i><span>Siswa aktif</span></div>
                <div class="kpi-value">{{ number_format($usage['students_used']) }}</div>
                <div class="kpi-meta tabular-nums">{{ number_format($usage['students_archived']) }} arsip alumni</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-person-badge"></i><span>Akun portal</span></div>
                @if($portalEnabled)
                    <div class="kpi-value">
                        {{ number_format($usage['student_accounts_used']) }}
                        <span class="kpi-suffix">/ {{ $usage['student_accounts_max'] ? number_format($usage['student_accounts_max']) : '∞' }}</span>
                    </div>
                    <div class="quota-progress mb-1">
                        <div class="quota-progress-bar {{ $saPct >= 95 ? 'quota-danger' : ($saPct >= 80 ? 'quota-warn' : '') }}" style="width: {{ $saPct }}%;"></div>
                    </div>
                    <div class="kpi-meta">Paket {{ $school->plan?->name }}</div>
                @else
                    <div class="kpi-value kpi-value-compact">Nonaktif</div>
                    <div class="kpi-meta">Tersedia di paket Pro</div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-calendar2-check"></i><span>Hadir hari ini</span></div>
                <div class="kpi-value">
                    {{ number_format($attendanceToday['present']) }}
                    <span class="kpi-suffix">/ {{ number_format($attendanceToday['total']) }}</span>
                </div>
                <div class="kpi-meta tabular-nums">{{ $classesCount }} kelas &middot; {{ $teachersCount }} guru</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-wallet2"></i><span>SPP bulan ini</span></div>
                <div class="kpi-value kpi-value-currency">Rp {{ number_format($financeSummary['month_income'], 0, ',', '.') }}</div>
                <div class="kpi-meta text-aplika-danger tabular-nums">Tunggakan Rp {{ number_format($financeSummary['arrears'], 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card card-aplika h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="aplika-section-title">Akademik</h2>
                <a href="{{ route('school.reports.index') }}" class="btn-ghost">Raport</a>
            </div>
            <div class="aplika-list-divider">
                <div class="aplika-list-row d-flex justify-content-between align-items-center">
                    <span class="text-muted">Jadwal hari ini</span>
                    <span class="fw-semibold tabular-nums">{{ $todaySchedulesCount }} sesi</span>
                </div>
                <div class="aplika-list-row d-flex justify-content-between align-items-center">
                    <span class="text-muted">Raport draft</span>
                    <span class="fw-semibold tabular-nums">{{ $reportSummary['draft'] }}</span>
                </div>
                <div class="aplika-list-row d-flex justify-content-between align-items-center">
                    <span class="text-muted">Raport terbit</span>
                    <span class="fw-semibold tabular-nums text-aplika-active">{{ $reportSummary['published'] }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card card-aplika h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="aplika-section-title">Ujian aktif</h2>
                <a href="{{ route('school.exams.index') }}" class="btn-ghost">Kelola</a>
            </div>
            <div class="aplika-list-divider">
                @forelse($upcomingExams as $exam)
                    <a href="{{ route('school.exams.show', $exam) }}" class="aplika-list-row d-flex justify-content-between align-items-center text-decoration-none text-dark gap-2">
                        <div class="min-w-0">
                            <div class="fw-medium text-truncate">{{ $exam->title }}</div>
                            <div class="text-meta tabular-nums">{{ $exam->start_date->format('d M') }} &ndash; {{ $exam->end_date->format('d M Y') }}</div>
                        </div>
                        <span class="status-pill {{ $exam->is_published ? 'status-active' : 'status-neutral' }}">
                            <span class="status-dot"></span><span>{{ $exam->is_published ? 'Terbit' : 'Draft' }}</span>
                        </span>
                    </a>
                @empty
                    <div class="aplika-list-row text-meta-sm text-center py-4">Belum ada jadwal ujian</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card card-aplika h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="aplika-section-title">Lomba &amp; beasiswa</h2>
                <a href="{{ route('school.opportunities.index') }}" class="btn-ghost">Semua</a>
            </div>
            <div class="aplika-list-divider">
                @forelse($opportunities as $item)
                    <div class="aplika-list-row d-flex justify-content-between align-items-center gap-2">
                        <div class="min-w-0">
                            <div class="fw-medium text-truncate">{{ $item->title }}</div>
                            <div class="text-meta">
                                {{ $item->typeLabel() }}{{ $item->deadline_date ? ' · '.$item->deadline_date->format('d M Y') : '' }}
                            </div>
                        </div>
                        @if($item->is_global)
                            <span class="plan-tag">Pusat</span>
                        @endif
                    </div>
                @empty
                    <div class="aplika-list-row text-meta-sm text-center py-4">Belum ada informasi</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
