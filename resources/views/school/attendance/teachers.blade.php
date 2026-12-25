@extends('layouts.app')

@section('title', 'Absensi guru & staf')

@section('content')
<div class="aplika-action-row">
    <nav class="aplika-segmented" aria-label="Menu absensi">
        <a href="{{ route('school.attendance.index') }}">Siswa</a>
        <a href="{{ route('school.attendance.teachers') }}" class="active">Guru &amp; staf</a>
        <a href="{{ route('school.attendance.scanner') }}">Scanner QR</a>
        <a href="{{ route('school.attendance.recap') }}">Rekap</a>
        @if(auth()->user()->school?->hasFeature('attendance_analytics'))
            <a href="{{ route('school.attendance.analytics') }}">Analitik</a>
        @endif
    </nav>
</div>

<div class="card card-aplika mb-3">
    <div class="card-body card-body-compact">
        <form method="GET" action="{{ route('school.attendance.teachers') }}" class="row g-2 align-items-end">
            <div class="col-7 col-md-3">
                <label class="form-label">Tanggal</label>
                <input type="date" name="date" value="{{ $selectedDate }}" class="form-control form-control-sm tabular-nums">
            </div>
            <div class="col-5 col-md-2">
                <button type="submit" class="btn btn-sm btn-aplika-secondary w-100">Tampilkan</button>
            </div>
        </form>
    </div>
</div>

<div class="card card-aplika">
    @if($teachers->isEmpty())
        <div class="card-body text-center py-5">
            <div class="text-meta-sm mb-3">Belum ada guru atau staf aktif.</div>
            <a href="{{ route('school.teachers.index') }}" class="btn btn-aplika-primary">Kelola guru &amp; staf</a>
        </div>
    @else
        <form method="POST" action="{{ route('school.attendance.teachers.store') }}">
            @csrf
            <input type="hidden" name="attendance_date" value="{{ $selectedDate }}">

            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h2 class="aplika-section-title tabular-nums">
                    Kehadiran &middot; {{ \Illuminate\Support\Carbon::parse($selectedDate)->format('d M Y') }}
                </h2>
                <button type="submit" class="btn btn-sm btn-aplika-primary">Simpan absensi</button>
            </div>

            <div class="table-responsive">
                <table class="table table-aplika table-responsive-cards">
                    <thead>
                    <tr>
                        <th>Nama lengkap</th>
                        <th>Jabatan</th>
                        <th class="text-nowrap">Jam Masuk / Pulang</th>
                        <th class="col-w-status">Status</th>
                        <th class="col-w-note">Keterangan</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($teachers as $teacher)
                        @php
                            $existing = $existingMap[$teacher->id] ?? null;
                            $currentStatus = $existing?->status ?? \App\Models\Attendance::STATUS_PRESENT;
                        @endphp
                        <tr>
                            <td class="card-cell-title">
                                <div class="fw-semibold">{{ $teacher->full_name }}</div>
                                <div class="text-meta d-md-none">{{ $teacher->position }}</div>
                            </td>
                            <td class="d-none d-md-table-cell"><span class="plan-tag">{{ $teacher->position }}</span></td>
                            <td data-label="Jam" class="tabular-nums text-nowrap">
                                @if($existing && ($existing->check_in_at || $existing->check_out_at))
                                    <div class="small fw-medium">
                                        {{ $existing->check_in_at?->format('H:i') ?? '--:--' }}
                                        &ndash;
                                        {{ $existing->check_out_at?->format('H:i') ?? '--:--' }}
                                    </div>
                                    <div class="text-meta">{{ $existing->methodLabel() }}</div>
                                @else
                                    <span class="text-meta">&mdash;</span>
                                @endif
                            </td>
                            <td data-label="Status">
                                <select name="entries[{{ $teacher->id }}][status]" class="form-select form-select-sm">
                                    @foreach($statusOptions as $val => $label)
                                        <option value="{{ $val }}" @selected($currentStatus === $val)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td data-label="Keterangan">
                                <input type="text" name="entries[{{ $teacher->id }}][notes]" value="{{ $existing?->notes }}" class="form-control form-control-sm" placeholder="Opsional">
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-body border-top d-flex justify-content-end">
                <button type="submit" class="btn btn-aplika-primary">Simpan absensi</button>
            </div>
        </form>
    @endif
</div>
@endsection
