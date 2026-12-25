@extends('layouts.student')

@section('title', 'Beranda')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="aplika-page-title">{{ $student->full_name }}</h1>
        <div class="text-meta-sm tabular-nums">
            {{ $student->nis }} &middot; {{ $student->academicClass?->name ?? 'Belum ada kelas' }}{{ $activeTerm ? ' · '.$activeTerm->label : '' }}
        </div>
    </div>
    @if($student->cohort_year)
        <span class="plan-tag tabular-nums">Angkatan {{ $student->cohort_year }}</span>
    @endif
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-bar-chart"></i><span>Rata-rata</span></div>
                <div class="kpi-value">{{ $avgGrade !== null ? number_format((float) $avgGrade, 1) : '-' }}</div>
                <div class="kpi-meta"><a href="{{ route('student.grades') }}" class="text-decoration-none text-aplika-primary fw-medium">Rekap nilai</a></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-calendar2-check"></i><span>Kehadiran</span></div>
                <div class="kpi-value">{{ $attendanceTotal > 0 ? round(($attendancePresent / $attendanceTotal) * 100).'%' : '-' }}</div>
                <div class="kpi-meta tabular-nums">{{ $attendancePresent }}/{{ $attendanceTotal }} hadir</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-card-heading"></i><span>Ujian</span></div>
                <div class="kpi-value">{{ $upcomingExamsCount }}</div>
                <div class="kpi-meta"><a href="{{ route('student.exams') }}" class="text-decoration-none text-aplika-primary fw-medium">Kartu ujian</a></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-wallet2"></i><span>Tunggakan</span></div>
                <div class="kpi-value kpi-value-compact {{ $unpaidBillsTotal > 0 ? 'text-aplika-danger' : '' }}">
                    Rp {{ number_format($unpaidBillsTotal, 0, ',', '.') }}
                </div>
                <div class="kpi-meta"><a href="{{ route('student.bills') }}" class="text-decoration-none text-aplika-primary fw-medium">Lihat tagihan</a></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card card-aplika h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="aplika-section-title">Jadwal hari ini</h2>
                <a href="{{ route('student.schedules') }}" class="btn-ghost">Semua</a>
            </div>
            <div class="aplika-list-divider">
                @forelse($todaySchedules as $slot)
                    <div class="aplika-list-row d-flex justify-content-between align-items-center gap-2">
                        <div class="min-w-0">
                            <div class="schedule-time">{{ $slot->start_time }} &ndash; {{ $slot->end_time }}</div>
                            <div class="fw-semibold text-truncate">{{ $slot->subject?->name }}</div>
                            <div class="text-meta text-truncate">{{ $slot->teacher?->full_name ?? '-' }}</div>
                        </div>
                        @if($slot->room)
                            <span class="plan-tag flex-shrink-0">{{ $slot->room }}</span>
                        @endif
                    </div>
                @empty
                    <div class="aplika-list-row text-center text-meta-sm py-4">Tidak ada jadwal hari ini</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-aplika h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="aplika-section-title">Lomba &amp; beasiswa</h2>
                <a href="{{ route('student.opportunities') }}" class="btn-ghost">Jelajahi</a>
            </div>
            <div class="aplika-list-divider">
                @forelse($latestOpportunities as $item)
                    <div class="aplika-list-row d-flex justify-content-between align-items-center gap-2">
                        <div class="min-w-0">
                            <div class="fw-semibold text-truncate">{{ $item->title }}</div>
                            <div class="text-meta">{{ $item->typeLabel() }}{{ $item->deadline_date ? ' · s/d '.$item->deadline_date->format('d M Y') : '' }}</div>
                        </div>
                        <span class="plan-tag flex-shrink-0">{{ $item->is_global ? 'Pusat' : 'Sekolah' }}</span>
                    </div>
                @empty
                    <div class="aplika-list-row text-center text-meta-sm py-4">Belum ada info terbaru</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
