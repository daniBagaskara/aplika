@extends('layouts.student')

@section('title', 'Beranda')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="aplika-page-title mb-0">{{ $student->full_name }}</h1>
        <div class="text-meta-sm tabular-nums">
            {{ $student->nis }} &middot; {{ $student->academicClass?->name ?? 'Belum ada kelas' }}{{ $activeTerm ? ' · '.$activeTerm->label : '' }}
            &middot; <span class="js-live-date"></span>
        </div>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="plan-tag tabular-nums fs-6 px-3 py-1">
            <i class="bi bi-clock me-1"></i><span class="js-live-clock">--:--:--</span>
        </span>
        <a href="{{ route('student.attendance') }}" class="btn btn-sm btn-aplika-primary">
            <i class="bi bi-qr-code me-1"></i> QR Absensi
        </a>
    </div>
</div>

@if($holidayStatus['is_day_off'])
    <div class="alert-aplika alert-aplika-success mb-3">
        <div>
            <i class="bi bi-calendar-heart me-2"></i>
            <strong>Hari Libur:</strong> {{ $holidayStatus['label'] }}. Tidak wajib absen hari ini.
        </div>
    </div>
@endif

<div class="card card-aplika mb-3">
    <div class="card-body py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <div class="text-meta mb-1">Status absensi hari ini</div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                @if($todayAttendance)
                    <span class="status-pill {{ $todayAttendance->statusBadgeClass() }}">
                        <span class="status-dot"></span><span>{{ $todayAttendance->statusLabel() }}</span>
                    </span>
                    <span class="small text-muted tabular-nums">
                        Masuk: <strong>{{ $todayAttendance->check_in_at?->format('H:i') ?? '-' }}</strong>
                        &middot; Pulang: <strong>{{ $todayAttendance->check_out_at?->format('H:i') ?? '-' }}</strong>
                    </span>
                @else
                    <span class="status-pill {{ $holidayStatus['is_day_off'] ? 'status-neutral' : 'status-warning' }}">
                        <span class="status-dot"></span><span>{{ $holidayStatus['is_day_off'] ? 'Hari Libur' : 'Belum Absen' }}</span>
                    </span>
                    <span class="small text-muted tabular-nums">Batas masuk {{ $school->attendanceInCutoff('student') }}</span>
                @endif
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('student.attendance') }}" class="btn btn-sm btn-aplika-secondary">
                <i class="bi bi-file-earmark-bar-graph me-1"></i> Laporan &amp; Izin
            </a>
        </div>
    </div>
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
                <div class="kpi-meta tabular-nums"><a href="{{ route('student.attendance') }}" class="text-decoration-none text-aplika-primary fw-medium">{{ $attendancePresent }}/{{ $attendanceTotal }} hadir</a></div>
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

@if($upcomingCalendar->isNotEmpty())
    <div class="card card-aplika mt-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h2 class="aplika-section-title">Kalender pendidikan terdekat</h2>
            <span class="plan-tag tabular-nums">{{ $upcomingCalendar->count() }} agenda</span>
        </div>
        <div class="aplika-list-divider">
            @foreach($upcomingCalendar as $ev)
                <div class="aplika-list-row d-flex justify-content-between align-items-center gap-2">
                    <div class="min-w-0">
                        <div class="fw-semibold text-truncate">{{ $ev->title }}</div>
                        <div class="text-meta tabular-nums">
                            {{ $ev->start_date->format('d M Y') }}@if(! $ev->start_date->isSameDay($ev->end_date)) &ndash; {{ $ev->end_date->format('d M Y') }}@endif
                            &middot; {{ $ev->typeLabel() }}
                        </div>
                    </div>
                    <span class="status-pill {{ $ev->is_day_off ? 'status-warning' : 'status-active' }} flex-shrink-0">
                        <span class="status-dot"></span><span>{{ $ev->is_day_off ? 'Libur' : 'Agenda' }}</span>
                    </span>
                </div>
            @endforeach
        </div>
    </div>
@endif
@endsection
