@extends('layouts.app')

@section('title', 'Laporan absensi saya')

@section('content')
<div class="aplika-action-row">
    <div>
        <div class="aplika-page-subtitle">{{ $teacher->full_name }} &middot; {{ $teacher->position }}</div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('school.leaves.index', ['tab' => 'teachers']) }}" class="btn btn-sm btn-aplika-secondary">
            <i class="bi bi-envelope-paper me-1"></i> Ajukan Izin / Dinas
        </a>
        <a href="{{ route('dashboard') }}" class="btn btn-sm btn-aplika-primary">
            <i class="bi bi-qr-code me-1"></i> QR Absensi Saya
        </a>
    </div>
</div>

<div class="card card-aplika mb-3">
    <div class="card-body card-body-compact">
        <form method="GET" action="{{ route('school.attendance.my-report') }}" class="row g-2 align-items-end">
            <div class="col-6 col-md-4">
                <label class="form-label">Bulan</label>
                @php
                    $idMonths = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
                @endphp
                <select name="month" class="form-select form-select-sm">
                    @foreach($idMonths as $m => $mName)
                        <option value="{{ $m }}" @selected((int) $month === $m)>{{ $mName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label">Tahun</label>
                <input type="number" name="year" value="{{ $year }}" min="2020" max="2035" class="form-control form-control-sm tabular-nums">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-sm btn-aplika-secondary w-100">Tampilkan</button>
            </div>
        </form>
    </div>
</div>

<div class="row g-2 mb-3">
    <div class="col-4 col-md-2">
        <div class="card card-aplika h-100"><div class="card-body py-2 px-3">
            <div class="text-meta">Hadir</div>
            <div class="fs-4 fw-bold text-success tabular-nums">{{ $summary['present'] }}</div>
        </div></div>
    </div>
    <div class="col-4 col-md-2">
        <div class="card card-aplika h-100"><div class="card-body py-2 px-3">
            <div class="text-meta">Terlambat</div>
            <div class="fs-4 fw-bold text-warning tabular-nums">{{ $summary['late'] }}</div>
        </div></div>
    </div>
    <div class="col-4 col-md-2">
        <div class="card card-aplika h-100"><div class="card-body py-2 px-3">
            <div class="text-meta">Dinas</div>
            <div class="fs-4 fw-bold text-primary tabular-nums">{{ $summary['duty'] }}</div>
        </div></div>
    </div>
    <div class="col-4 col-md-2">
        <div class="card card-aplika h-100"><div class="card-body py-2 px-3">
            <div class="text-meta">Sakit</div>
            <div class="fs-4 fw-bold tabular-nums">{{ $summary['sick'] }}</div>
        </div></div>
    </div>
    <div class="col-4 col-md-2">
        <div class="card card-aplika h-100"><div class="card-body py-2 px-3">
            <div class="text-meta">Izin</div>
            <div class="fs-4 fw-bold tabular-nums">{{ $summary['permission'] }}</div>
        </div></div>
    </div>
    <div class="col-4 col-md-2">
        <div class="card card-aplika h-100"><div class="card-body py-2 px-3">
            <div class="text-meta">Hari Efektif</div>
            <div class="fs-4 fw-bold tabular-nums">{{ $effectiveDays }}</div>
        </div></div>
    </div>
</div>

<div class="card card-aplika">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="aplika-section-title">Riwayat kehadiran</h2>
        <span class="plan-tag tabular-nums">{{ $records->count() }} catatan</span>
    </div>
    @if($records->isEmpty())
        <div class="card-body text-center py-5 text-meta-sm">Belum ada catatan absensi pada bulan ini.</div>
    @else
        <div class="table-responsive">
            <table class="table table-aplika table-responsive-cards mb-0">
                <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Jam Masuk</th>
                    <th>Jam Pulang</th>
                    <th>Status</th>
                    <th>Metode</th>
                    <th>Keterangan</th>
                </tr>
                </thead>
                <tbody>
                @foreach($records as $rec)
                    <tr>
                        <td class="tabular-nums fw-medium">{{ $rec->attendance_date->format('d M Y') }}</td>
                        <td data-label="Jam Masuk" class="tabular-nums">{{ $rec->check_in_at?->format('H:i') ?? '-' }}</td>
                        <td data-label="Jam Pulang" class="tabular-nums">{{ $rec->check_out_at?->format('H:i') ?? '-' }}</td>
                        <td data-label="Status">
                            <span class="status-pill {{ $rec->statusBadgeClass() }}">
                                <span class="status-dot"></span><span>{{ $rec->statusLabel() }}</span>
                            </span>
                        </td>
                        <td data-label="Metode" class="text-meta">{{ $rec->methodLabel() }}</td>
                        <td data-label="Keterangan" class="text-meta">{{ $rec->notes ?: '-' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
