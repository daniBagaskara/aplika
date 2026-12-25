@extends('layouts.app')

@section('title', 'Analitik absensi')

@section('content')
<div class="aplika-action-row">
    <nav class="aplika-segmented" aria-label="Menu absensi">
        <a href="{{ route('school.attendance.index') }}">Siswa</a>
        @if(auth()->user()->hasRole('school_admin', 'principal'))
            <a href="{{ route('school.attendance.teachers') }}">Guru &amp; staf</a>
        @endif
        <a href="{{ route('school.attendance.scanner') }}"><i class="bi bi-qr-code-scan me-1"></i>Scanner QR</a>
        <a href="{{ route('school.attendance.recap') }}">Rekap</a>
        <a href="{{ route('school.attendance.analytics') }}" class="active">Analitik</a>
    </nav>
</div>

<div class="card card-aplika mb-3">
    <div class="card-body card-body-compact">
        <form method="GET" action="{{ route('school.attendance.analytics') }}" class="row g-2 align-items-end">
            <div class="col-6 col-md-2">
                <label class="form-label">Tahun</label>
                <input type="number" name="year" value="{{ $year }}" class="form-control form-control-sm tabular-nums">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label">Bulan</label>
                @php
                    $idMonths = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
                @endphp
                <select name="month" class="form-select form-select-sm">
                    <option value="">Sepanjang {{ $year }}</option>
                    @foreach($idMonths as $m => $mName)
                        <option value="{{ $m }}" @selected((int) $month === $m)>{{ $mName }}</option>
                    @endforeach
                </select>
            </div>
            @if($units->isNotEmpty())
                <div class="col-md-3">
                    <label class="form-label">Unit</label>
                    <select name="unit_id" class="form-select form-select-sm">
                        <option value="">Semua unit</option>
                        @foreach($units as $u)
                            <option value="{{ $u->id }}" @selected((int) $unitId === $u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="col-md-2">
                <button type="submit" class="btn btn-sm btn-aplika-primary w-100">Terapkan</button>
            </div>
        </form>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card card-aplika h-100">
            <div class="card-header"><h2 class="aplika-section-title">Kehadiran per rombel (%)</h2></div>
            <div class="card-body">
                <div class="chart-wrap-md">
                    <canvas id="classAttendanceChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card card-aplika h-100">
            <div class="card-header"><h2 class="aplika-section-title">Terlambat / alpa berulang</h2></div>
            @if(count($analytics['recurring']) === 0)
                <div class="card-body text-meta-sm text-center py-5">Tidak ada keterlambatan atau alpa pada periode ini.</div>
            @else
                <div class="table-responsive d-none d-md-block">
                    <table class="table table-aplika js-datatable">
                        <thead>
                        <tr>
                            <th>Siswa</th>
                            <th>NIS &amp; rombel</th>
                            <th class="text-center">Telat</th>
                            <th class="text-center">Alpa</th>
                            <th class="text-end">Total</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($analytics['recurring'] as $row)
                            <tr>
                                <td class="fw-semibold">{{ $row['name'] }}</td>
                                <td class="text-muted tabular-nums">{{ $row['meta'] }}</td>
                                <td class="text-center tabular-nums text-aplika-warning fw-medium">{{ $row['late'] }}</td>
                                <td class="text-center tabular-nums text-aplika-danger fw-medium">{{ $row['absent'] }}</td>
                                <td class="text-end tabular-nums fw-bold">{{ $row['total_issues'] }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="aplika-list-divider d-md-none">
                    @foreach($analytics['recurring'] as $row)
                        <div class="aplika-list-row">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="min-w-0">
                                    <div class="fw-semibold text-truncate">{{ $row['name'] }}</div>
                                    <div class="text-meta tabular-nums">{{ $row['meta'] }}</div>
                                </div>
                                <span class="plan-tag tabular-nums">{{ $row['total_issues'] }}x</span>
                            </div>
                            <div class="d-flex gap-3 text-meta mt-2 tabular-nums">
                                <span>Telat: <strong class="text-aplika-warning">{{ $row['late'] }}</strong></span>
                                <span>Alpa: <strong class="text-aplika-danger">{{ $row['absent'] }}</strong></span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('classAttendanceChart');
    if (!canvas || typeof Chart === 'undefined') return;

    const classData = @json($analytics['by_class']);
    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: classData.map(item => item.label),
            datasets: [{
                label: 'Kehadiran (%)',
                data: classData.map(item => item.rate),
                backgroundColor: window.aplikaToken('--aplika-accent-bar', '#0D9488'),
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, max: 100, grid: { color: window.aplikaToken('--aplika-border', '#E2E8F0') } },
                x: { grid: { display: false } }
            }
        }
    });
});
</script>
@endpush
