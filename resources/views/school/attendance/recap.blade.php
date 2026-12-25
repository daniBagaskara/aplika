@extends('layouts.app')

@section('title', 'Rekap kehadiran')

@section('content')
<div class="aplika-action-row">
    <nav class="aplika-segmented" aria-label="Menu absensi">
        <a href="{{ route('school.attendance.index') }}">Siswa</a>
        @if(auth()->user()->hasRole('school_admin', 'principal'))
            <a href="{{ route('school.attendance.teachers') }}">Guru &amp; staf</a>
        @endif
        <a href="{{ route('school.attendance.scanner') }}">Scanner QR</a>
        <a href="{{ route('school.attendance.recap') }}" class="active">Rekap</a>
        @if($school->hasFeature('attendance_analytics'))
            <a href="{{ route('school.attendance.analytics') }}">Analitik</a>
        @endif
    </nav>
</div>

<div class="card card-aplika mb-3">
    <div class="card-body card-body-compact">
        <form method="GET" action="{{ route('school.attendance.recap') }}" class="row g-2 align-items-end">
            <div class="col-6 col-md-2">
                <label class="form-label">Sasaran</label>
                <select name="target_type" id="target_type" class="form-select form-select-sm">
                    <option value="student" @selected($targetType === 'student')>Siswa</option>
                    <option value="teacher" @selected($targetType === 'teacher')>Guru &amp; Staf</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">Periode</label>
                <select name="mode" id="recap_mode" class="form-select form-select-sm">
                    <option value="month" @selected($mode === 'month')>Bulanan</option>
                    <option value="semester" @selected($mode === 'semester')>Semesteran</option>
                </select>
            </div>
            <div class="col-6 col-md-2" id="month_wrap">
                <label class="form-label">Bulan</label>
                <select name="month" class="form-select form-select-sm">
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" @selected((int) $month === $m)>Bulan {{ $m }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-6 col-md-2" id="semester_wrap">
                <label class="form-label">Semester</label>
                <select name="semester" class="form-select form-select-sm">
                    <option value="1" @selected((int) $semester === 1)>Ganjil</option>
                    <option value="2" @selected((int) $semester === 2)>Genap</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">Tahun</label>
                <input type="number" name="year" value="{{ $year }}" class="form-control form-control-sm tabular-nums">
            </div>
            <div class="col-6 col-md-2" id="class_filter_wrap">
                <label class="form-label">Rombel</label>
                <select name="class_id" class="form-select form-select-sm">
                    <option value="">Semua rombel</option>
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}" @selected((int) $classId === $cls->id)>{{ $cls->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-2">
                <button type="submit" class="btn btn-sm btn-aplika-primary w-100">Tampilkan</button>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card card-aplika h-100">
            <div class="card-header"><h2 class="aplika-section-title">Distribusi status</h2></div>
            <div class="card-body">
                <div class="chart-wrap-sm">
                    <canvas id="attendanceChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card card-aplika h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="aplika-section-title">Total catatan</h2>
                <span class="plan-tag tabular-nums">{{ $recap['effective_days'] ?? 0 }} hari efektif</span>
            </div>
            <div class="aplika-list-divider">
                <div class="aplika-list-row d-flex justify-content-between">
                    <span>Hadir tepat waktu</span>
                    <strong class="tabular-nums text-aplika-active">{{ number_format($recap['chart']['present']) }}</strong>
                </div>
                <div class="aplika-list-row d-flex justify-content-between">
                    <span>Terlambat</span>
                    <strong class="tabular-nums text-aplika-warning">{{ number_format($recap['chart']['late']) }}</strong>
                </div>
                @if($targetType === 'teacher')
                    <div class="aplika-list-row d-flex justify-content-between">
                        <span>Tugas Dinas Luar</span>
                        <strong class="tabular-nums text-primary">{{ number_format($recap['chart']['duty'] ?? 0) }}</strong>
                    </div>
                @endif
                <div class="aplika-list-row d-flex justify-content-between">
                    <span>Sakit</span>
                    <strong class="tabular-nums">{{ number_format($recap['chart']['sick']) }}</strong>
                </div>
                <div class="aplika-list-row d-flex justify-content-between">
                    <span>Izin</span>
                    <strong class="tabular-nums">{{ number_format($recap['chart']['permission']) }}</strong>
                </div>
                <div class="aplika-list-row d-flex justify-content-between">
                    <span>Alpa</span>
                    <strong class="tabular-nums text-aplika-danger">{{ number_format($recap['chart']['absent']) }}</strong>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card card-aplika">
    <div class="card-header">
        <h2 class="aplika-section-title">Rekap per {{ $targetType === 'teacher' ? 'guru & staf' : 'siswa' }}</h2>
    </div>
    @if(count($recap['rows']) === 0)
        <div class="card-body text-center py-5 text-meta-sm">Belum ada data pada periode ini.</div>
    @else
        <div class="table-responsive d-none d-md-block">
            <table class="table table-aplika js-datatable">
                <thead>
                <tr>
                    <th>Nama</th>
                    <th>Keterangan</th>
                    <th class="text-center">Hadir</th>
                    <th class="text-center">Telat</th>
                    @if($targetType === 'teacher')
                        <th class="text-center">Dinas</th>
                    @endif
                    <th class="text-center">Sakit</th>
                    <th class="text-center">Izin</th>
                    <th class="text-center">Alpa</th>
                    <th class="text-end">Hadir (%)</th>
                </tr>
                </thead>
                <tbody>
                @foreach($recap['rows'] as $row)
                    <tr>
                        <td class="fw-semibold">{{ $row['name'] }}</td>
                        <td class="text-muted tabular-nums">{{ $row['meta'] }}</td>
                        <td class="text-center tabular-nums">{{ $row['present'] }}</td>
                        <td class="text-center tabular-nums">{{ $row['late'] }}</td>
                        @if($targetType === 'teacher')
                            <td class="text-center tabular-nums text-primary fw-medium">{{ $row['duty'] ?? 0 }}</td>
                        @endif
                        <td class="text-center tabular-nums">{{ $row['sick'] }}</td>
                        <td class="text-center tabular-nums">{{ $row['permission'] }}</td>
                        <td class="text-center tabular-nums">{{ $row['absent'] }}</td>
                        <td class="text-end tabular-nums fw-semibold">
                            {{ $row['total'] > 0 ? $row['rate'].'%' : '-' }}
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="aplika-list-divider d-md-none">
            @foreach($recap['rows'] as $row)
                <div class="aplika-list-row">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div class="min-w-0">
                            <div class="fw-semibold text-truncate">{{ $row['name'] }}</div>
                            <div class="text-meta tabular-nums">{{ $row['meta'] }}</div>
                        </div>
                        <span class="plan-tag tabular-nums">{{ $row['total'] > 0 ? $row['rate'].'%' : '-' }}</span>
                    </div>
                    <div class="d-flex flex-wrap gap-3 text-meta tabular-nums">
                        <span>H: <strong class="text-aplika-active">{{ $row['present'] }}</strong></span>
                        <span>T: <strong class="text-aplika-warning">{{ $row['late'] }}</strong></span>
                        @if($targetType === 'teacher')
                            <span>D: <strong class="text-primary">{{ $row['duty'] ?? 0 }}</strong></span>
                        @endif
                        <span>S: <strong class="text-dark">{{ $row['sick'] }}</strong></span>
                        <span>I: <strong class="text-dark">{{ $row['permission'] }}</strong></span>
                        <span>A: <strong class="text-aplika-danger">{{ $row['absent'] }}</strong></span>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modeSelect = document.getElementById('recap_mode');
    const monthWrap = document.getElementById('month_wrap');
    const semesterWrap = document.getElementById('semester_wrap');
    const targetSelect = document.getElementById('target_type');
    const classWrap = document.getElementById('class_filter_wrap');

    function syncFilters() {
        if (modeSelect) {
            const isMonth = modeSelect.value === 'month';
            if (monthWrap) monthWrap.style.display = isMonth ? 'block' : 'none';
            if (semesterWrap) semesterWrap.style.display = isMonth ? 'none' : 'block';
        }
        if (targetSelect && classWrap) {
            classWrap.style.display = targetSelect.value === 'student' ? 'block' : 'none';
        }
    }

    if (modeSelect) modeSelect.addEventListener('change', syncFilters);
    if (targetSelect) targetSelect.addEventListener('change', syncFilters);
    syncFilters();

    const canvas = document.getElementById('attendanceChart');
    if (!canvas || typeof Chart === 'undefined') return;

    const isTeacherTarget = @json($targetType === 'teacher');
    const chartLabels = isTeacherTarget
        ? ['Hadir', 'Terlambat', 'Dinas', 'Sakit', 'Izin', 'Alpa']
        : ['Hadir', 'Terlambat', 'Sakit', 'Izin', 'Alpa'];
    const chartData = isTeacherTarget
        ? [
            {{ $recap['chart']['present'] }},
            {{ $recap['chart']['late'] }},
            {{ $recap['chart']['duty'] ?? 0 }},
            {{ $recap['chart']['sick'] }},
            {{ $recap['chart']['permission'] }},
            {{ $recap['chart']['absent'] }}
        ]
        : [
            {{ $recap['chart']['present'] }},
            {{ $recap['chart']['late'] }},
            {{ $recap['chart']['sick'] }},
            {{ $recap['chart']['permission'] }},
            {{ $recap['chart']['absent'] }}
        ];
    const chartColors = isTeacherTarget
        ? [
            window.aplikaToken('--aplika-accent-bar', '#0D9488'),
            window.aplikaToken('--aplika-warning-dot', '#D97706'),
            '#0284C7',
            window.aplikaToken('--aplika-primary', '#1D4ED8'),
            window.aplikaToken('--aplika-neutral-dot', '#94A3B8'),
            window.aplikaToken('--aplika-danger-dot', '#DC2626')
        ]
        : [
            window.aplikaToken('--aplika-accent-bar', '#0D9488'),
            window.aplikaToken('--aplika-warning-dot', '#D97706'),
            window.aplikaToken('--aplika-primary', '#1D4ED8'),
            window.aplikaToken('--aplika-neutral-dot', '#94A3B8'),
            window.aplikaToken('--aplika-danger-dot', '#DC2626')
        ];

    new Chart(canvas, {
        type: 'doughnut',
        data: {
            labels: chartLabels,
            datasets: [{
                data: chartData,
                backgroundColor: chartColors,
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '62%',
            plugins: {
                legend: { position: 'right' }
            }
        }
    });
});
</script>
@endpush
