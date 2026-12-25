@extends('layouts.app')

@section('title', 'Rekap kehadiran')

@push('styles')
<style>
    .att-matrix-table th,
    .att-matrix-table td {
        padding: 0.35rem 0.25rem !important;
        text-align: center;
        font-size: 12px;
        vertical-align: middle;
        white-space: nowrap;
    }
    .att-matrix-table th.sticky-col,
    .att-matrix-table td.sticky-col {
        position: sticky;
        left: 0;
        background: #FFFFFF;
        z-index: 2;
        text-align: left;
        padding-left: 0.75rem !important;
        padding-right: 0.75rem !important;
        min-width: 185px;
        border-right: 1px solid #E2E8F0;
    }
    .att-cell {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
        border-radius: 6px;
        font-weight: 700;
        font-size: 11px;
    }
    .att-cell-H { background: #DCFCE7; color: #166534; }
    .att-cell-T { background: #FEF3C7; color: #92400E; }
    .att-cell-D { background: #E0F2FE; color: #075985; }
    .att-cell-S { background: #EDE9FE; color: #5B21B6; }
    .att-cell-I { background: #F1F5F9; color: #334155; }
    .att-cell-A { background: #FEE2E2; color: #991B1B; }
    .att-cell-L { background: #F8FAFC; color: #CBD5E1; font-weight: 500; }
    .att-zero { color: #CBD5E1 !important; font-weight: 400; }
    .att-rate-bar {
        width: 64px;
        height: 6px;
        background: #E2E8F0;
        border-radius: 999px;
        overflow: hidden;
        display: inline-block;
        vertical-align: middle;
    }
    .att-rate-fill { height: 100%; border-radius: 999px; }
</style>
@endpush

@section('content')
@php
    $monthNames = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $exportParams = array_filter([
        'target_type' => $targetType,
        'mode' => $mode,
        'year' => $year,
        'month' => $month,
        'semester' => $semester,
        'class_id' => $classId,
    ], fn ($v) => $v !== null && $v !== '');
@endphp

<div class="aplika-action-row">
    <nav class="aplika-segmented" aria-label="Menu absensi">
        <a href="{{ route('school.attendance.index') }}">Siswa</a>
        @if(auth()->user()->hasRole('school_admin', 'principal'))
            <a href="{{ route('school.attendance.teachers') }}">Guru &amp; staf</a>
        @endif
        <a href="{{ route('school.attendance.scanner') }}"><i class="bi bi-qr-code-scan me-1"></i>Scanner QR</a>
        <a href="{{ route('school.attendance.recap') }}" class="active">Rekap</a>
        @if($school->hasFeature('attendance_analytics'))
            <a href="{{ route('school.attendance.analytics') }}">Analitik</a>
        @endif
    </nav>

    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('school.attendance.recap.export', [...$exportParams, 'format' => 'xlsx']) }}" class="btn btn-sm btn-aplika-primary">
            <i class="bi bi-file-earmark-excel me-1"></i> Export Excel (.xlsx)
        </a>
        <a href="{{ route('school.attendance.recap.export', [...$exportParams, 'format' => 'csv']) }}" class="btn btn-sm btn-aplika-secondary">
            <i class="bi bi-filetype-csv me-1"></i> CSV
        </a>
    </div>
</div>

<div class="card card-aplika mb-3">
    <div class="card-body card-body-compact">
        <form method="GET" action="{{ route('school.attendance.recap') }}" class="row g-2 align-items-end">
            <input type="hidden" name="view" value="{{ $viewMode }}">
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
                        <option value="{{ $m }}" @selected((int) $month === $m)>{{ $monthNames[$m] }}</option>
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
            <div class="col-6 col-md-1">
                <label class="form-label">Tahun</label>
                <input type="number" name="year" value="{{ $year }}" min="2020" max="2035" class="form-control form-control-sm tabular-nums">
            </div>
            <div class="col-6 col-md-3" id="class_filter_wrap">
                <label class="form-label">Rombel / Kelas</label>
                <select name="class_id" class="form-select form-select-sm js-select2" data-placeholder="Semua rombel">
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

<div class="row g-2 mb-3">
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card card-aplika h-100"><div class="card-body py-2 px-3">
            <div class="text-meta">Rata-rata Hadir</div>
            <div class="fs-4 fw-bold text-aplika-active tabular-nums">{{ $recap['total_records'] > 0 ? $recap['avg_rate'].'%' : '-' }}</div>
            <div class="text-meta tabular-nums">{{ $recap['effective_days'] ?? 0 }} hari efektif</div>
        </div></div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card card-aplika h-100"><div class="card-body py-2 px-3">
            <div class="text-meta">Hadir Tepat</div>
            <div class="fs-4 fw-bold text-success tabular-nums">{{ number_format($recap['chart']['present']) }}</div>
            <div class="text-meta">Catatan</div>
        </div></div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card card-aplika h-100"><div class="card-body py-2 px-3">
            <div class="text-meta">Terlambat</div>
            <div class="fs-4 fw-bold text-warning tabular-nums">{{ number_format($recap['chart']['late']) }}</div>
            <div class="text-meta">Catatan</div>
        </div></div>
    </div>
    @if($targetType === 'teacher')
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card card-aplika h-100"><div class="card-body py-2 px-3">
                <div class="text-meta">Tugas Dinas Luar</div>
                <div class="fs-4 fw-bold text-primary tabular-nums">{{ number_format($recap['chart']['duty'] ?? 0) }}</div>
                <div class="text-meta">Dihitung hadir</div>
            </div></div>
        </div>
    @else
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card card-aplika h-100"><div class="card-body py-2 px-3">
                <div class="text-meta">Sakit</div>
                <div class="fs-4 fw-bold tabular-nums">{{ number_format($recap['chart']['sick']) }}</div>
                <div class="text-meta">Catatan</div>
            </div></div>
        </div>
    @endif
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card card-aplika h-100"><div class="card-body py-2 px-3">
            <div class="text-meta">{{ $targetType === 'teacher' ? 'Sakit / Izin' : 'Izin' }}</div>
            <div class="fs-4 fw-bold tabular-nums">
                {{ number_format($targetType === 'teacher' ? ($recap['chart']['sick'] + $recap['chart']['permission']) : $recap['chart']['permission']) }}
            </div>
            <div class="text-meta">Berizin</div>
        </div></div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card card-aplika h-100"><div class="card-body py-2 px-3">
            <div class="text-meta">Alpa</div>
            <div class="fs-4 fw-bold text-danger tabular-nums">{{ number_format($recap['chart']['absent']) }}</div>
            <div class="text-meta">Tanpa keterangan</div>
        </div></div>
    </div>
</div>

<div class="card card-aplika">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h2 class="aplika-section-title mb-0">
                Rekap per {{ $targetType === 'teacher' ? 'guru & staf' : 'siswa' }}
            </h2>
            <div class="text-meta tabular-nums">
                {{ $mode === 'month' ? ($monthNames[$month] ?? 'Bulan '.$month).' '.$year : 'Semester '.($semester === 2 ? 'Genap' : 'Ganjil').' '.$year }}
                &middot; {{ count($recap['rows']) }} {{ $targetType === 'teacher' ? 'guru/staf' : 'siswa' }}
            </div>
        </div>

        @if($mode === 'month')
            <div class="btn-group btn-group-sm" role="group" aria-label="Tampilan rekap">
                <a href="{{ route('school.attendance.recap', [...$exportParams, 'view' => 'summary']) }}"
                   class="btn {{ $viewMode === 'summary' ? 'btn-aplika-primary' : 'btn-aplika-secondary' }}">
                    <i class="bi bi-table me-1"></i> Ringkasan
                </a>
                <a href="{{ route('school.attendance.recap', [...$exportParams, 'view' => 'matrix']) }}"
                   class="btn {{ $viewMode === 'matrix' ? 'btn-aplika-primary' : 'btn-aplika-secondary' }}">
                    <i class="bi bi-calendar3 me-1"></i> Matriks Tgl 1–31
                </a>
            </div>
        @endif
    </div>

    @if(count($recap['rows']) === 0)
        <div class="card-body text-center py-5 text-meta-sm">Belum ada data pada periode ini.</div>
    @elseif($viewMode === 'matrix' && $matrix !== null)
        <div class="card-body py-2 border-bottom bg-light d-flex flex-wrap align-items-center gap-2 small">
            <span class="fw-semibold text-muted me-1">Legenda:</span>
            <span><span class="att-cell att-cell-H">H</span> Hadir</span>
            <span><span class="att-cell att-cell-T">T</span> Terlambat</span>
            @if($targetType === 'teacher')
                <span><span class="att-cell att-cell-D">D</span> Dinas</span>
            @endif
            <span><span class="att-cell att-cell-S">S</span> Sakit</span>
            <span><span class="att-cell att-cell-I">I</span> Izin</span>
            <span><span class="att-cell att-cell-A">A</span> Alpa</span>
            <span><span class="att-cell att-cell-L">L</span> Libur</span>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm att-matrix-table mb-0">
                <thead class="table-light">
                <tr>
                    <th class="sticky-col">Nama ({{ $targetType === 'teacher' ? 'Jabatan' : 'Kelas' }})</th>
                    @foreach($matrix['days'] as $dayInfo)
                        <th class="{{ $dayInfo['is_day_off'] ? 'bg-light text-muted' : '' }}" title="{{ $dayInfo['date'] }}">
                            <div class="tabular-nums">{{ $dayInfo['day'] }}</div>
                            <div style="font-size:10px;font-weight:500;">{{ $dayInfo['weekday'] }}</div>
                        </th>
                    @endforeach
                    <th>H</th>
                    <th>T</th>
                    @if($targetType === 'teacher')<th>D</th>@endif
                    <th>S</th>
                    <th>I</th>
                    <th>A</th>
                    <th>%</th>
                </tr>
                </thead>
                <tbody>
                @foreach($matrix['rows'] as $mRow)
                    <tr>
                        <td class="sticky-col">
                            <div class="fw-semibold text-truncate" style="max-width: 175px;">{{ $mRow['name'] }}</div>
                            <div class="text-meta tabular-nums" style="font-size:11px;">{{ $mRow['identifier'] }} &middot; {{ $mRow['group'] }}</div>
                        </td>
                        @foreach($matrix['days'] as $dNum => $_)
                            @php $cell = $mRow['cells'][$dNum] ?? ['code' => '', 'title' => '']; @endphp
                            <td title="{{ $cell['title'] }}">
                                @if($cell['code'] !== '')
                                    <span class="att-cell att-cell-{{ $cell['code'] }}">{{ $cell['code'] }}</span>
                                @else
                                    <span class="text-muted opacity-25">&middot;</span>
                                @endif
                            </td>
                        @endforeach
                        <td class="tabular-nums fw-semibold {{ $mRow['present'] === 0 ? 'att-zero' : 'text-success' }}">{{ $mRow['present'] }}</td>
                        <td class="tabular-nums fw-semibold {{ $mRow['late'] === 0 ? 'att-zero' : 'text-warning' }}">{{ $mRow['late'] }}</td>
                        @if($targetType === 'teacher')
                            <td class="tabular-nums fw-semibold {{ $mRow['duty'] === 0 ? 'att-zero' : 'text-primary' }}">{{ $mRow['duty'] }}</td>
                        @endif
                        <td class="tabular-nums {{ $mRow['sick'] === 0 ? 'att-zero' : '' }}">{{ $mRow['sick'] }}</td>
                        <td class="tabular-nums {{ $mRow['permission'] === 0 ? 'att-zero' : '' }}">{{ $mRow['permission'] }}</td>
                        <td class="tabular-nums fw-semibold {{ $mRow['absent'] === 0 ? 'att-zero' : 'text-danger' }}">{{ $mRow['absent'] }}</td>
                        <td class="tabular-nums fw-bold">{{ $mRow['total'] > 0 ? $mRow['rate'].'%' : '-' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="table-responsive d-none d-md-block">
            <table class="table table-aplika js-datatable mb-0">
                <thead>
                <tr>
                    <th>{{ $targetType === 'teacher' ? 'NIP / NUPTK' : 'NIS' }}</th>
                    <th>Nama Lengkap</th>
                    <th>{{ $targetType === 'teacher' ? 'Jabatan' : 'Kelas' }}</th>
                    <th class="text-center">Hadir</th>
                    <th class="text-center">Telat</th>
                    @if($targetType === 'teacher')
                        <th class="text-center">Dinas</th>
                    @endif
                    <th class="text-center">Sakit</th>
                    <th class="text-center">Izin</th>
                    <th class="text-center">Alpa</th>
                    <th class="text-end">Kehadiran</th>
                </tr>
                </thead>
                <tbody>
                @foreach($recap['rows'] as $row)
                    @php
                        $rateColor = $row['rate'] >= 90 ? '#0D9488' : ($row['rate'] >= 75 ? '#D97706' : '#DC2626');
                    @endphp
                    <tr>
                        <td class="tabular-nums text-muted text-nowrap">{{ $row['identifier'] }}</td>
                        <td class="fw-semibold">{{ $row['name'] }}</td>
                        <td><span class="plan-tag">{{ $row['group'] }}</span></td>
                        <td class="text-center tabular-nums fw-semibold {{ $row['present'] === 0 ? 'att-zero' : 'text-success' }}">{{ $row['present'] }}</td>
                        <td class="text-center tabular-nums fw-semibold {{ $row['late'] === 0 ? 'att-zero' : 'text-warning' }}">{{ $row['late'] }}</td>
                        @if($targetType === 'teacher')
                            <td class="text-center tabular-nums fw-semibold {{ ($row['duty'] ?? 0) === 0 ? 'att-zero' : 'text-primary' }}">{{ $row['duty'] ?? 0 }}</td>
                        @endif
                        <td class="text-center tabular-nums {{ $row['sick'] === 0 ? 'att-zero' : '' }}">{{ $row['sick'] }}</td>
                        <td class="text-center tabular-nums {{ $row['permission'] === 0 ? 'att-zero' : '' }}">{{ $row['permission'] }}</td>
                        <td class="text-center tabular-nums fw-semibold {{ $row['absent'] === 0 ? 'att-zero' : 'text-danger' }}">{{ $row['absent'] }}</td>
                        <td class="text-end tabular-nums text-nowrap">
                            @if($row['total'] > 0)
                                <div class="d-inline-flex align-items-center gap-2">
                                    <span class="att-rate-bar">
                                        <span class="att-rate-fill" style="width: {{ min(100, $row['rate']) }}%; background: {{ $rateColor }};"></span>
                                    </span>
                                    <strong style="min-width: 44px;">{{ $row['rate'] }}%</strong>
                                </div>
                            @else
                                <span class="att-zero">&mdash;</span>
                            @endif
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
});
</script>
@endpush
