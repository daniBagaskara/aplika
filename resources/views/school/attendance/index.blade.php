@extends('layouts.app')

@section('title', 'Absensi siswa')

@section('content')
<div class="aplika-action-row">
    <nav class="aplika-segmented" aria-label="Menu absensi">
        <a href="{{ route('school.attendance.index') }}" class="active">Siswa</a>
        @if($canTeacherAndRecap && auth()->user()->hasRole('school_admin', 'principal'))
            <a href="{{ route('school.attendance.teachers') }}">Guru &amp; staf</a>
        @endif
        <a href="{{ route('school.attendance.scanner') }}">Scanner QR</a>
        @if($canTeacherAndRecap)
            <a href="{{ route('school.attendance.recap') }}">Rekap</a>
        @endif
        @if($school->hasFeature('attendance_analytics'))
            <a href="{{ route('school.attendance.analytics') }}">Analitik</a>
        @endif
    </nav>
</div>

<div class="card card-aplika mb-3">
    <div class="card-body card-body-compact">
        <form method="GET" action="{{ route('school.attendance.index') }}" class="row g-2 align-items-end">
            <div class="col-6 col-md-3">
                <label class="form-label">Tanggal</label>
                <input type="date" name="date" value="{{ $selectedDate }}" class="form-control form-control-sm tabular-nums">
            </div>
            <div class="col-md-5">
                <label class="form-label">Rombel / kelas</label>
                <select name="class_id" class="form-select form-select-sm js-select2" data-placeholder="Pilih rombel...">
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}" @selected((int) $selectedClassId === $cls->id)>
                            {{ $cls->name }} (TA {{ $cls->academic_year }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3">
                <button type="submit" class="btn btn-sm btn-aplika-secondary w-100">Tampilkan</button>
            </div>
        </form>
    </div>
</div>

<div class="card card-aplika">
    @if($classes->isEmpty())
        <div class="card-body text-center py-5">
            <div class="fw-semibold mb-1">Belum ada rombel / kelas dibuat</div>
            <div class="text-meta-sm mb-3">Buat rombel dan mata pelajaran secara otomatis dalam 1 klik atau tambah manual.</div>
            <div class="d-flex justify-content-center flex-wrap gap-2">
                @if(auth()->user()->isSchoolAdmin())
                    <a href="{{ route('school.setup.index') }}" class="btn btn-sm btn-aplika-primary"><i class="bi bi-magic me-1"></i> Setup Cepat 1-Klik</a>
                @endif
                <a href="{{ route('school.classes.index') }}" class="btn btn-sm btn-aplika-secondary">Kelola rombel</a>
            </div>
        </div>
    @elseif($students->isEmpty())
        <div class="card-body text-center py-5">
            <div class="text-meta-sm mb-3">Belum ada siswa aktif di rombel ini.</div>
            @if(auth()->user()->isSchoolAdmin())
                <a href="{{ route('school.students.import.form') }}" class="btn btn-sm btn-aplika-primary"><i class="bi bi-file-earmark-spreadsheet me-1"></i> Impor Siswa dari Excel</a>
            @endif
        </div>
    @else
        <form method="POST" action="{{ route('school.attendance.students.store') }}">
            @csrf
            <input type="hidden" name="attendance_date" value="{{ $selectedDate }}">
            <input type="hidden" name="class_id" value="{{ $selectedClassId }}">

            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h2 class="aplika-section-title tabular-nums">
                    Daftar hadir &middot; {{ \Illuminate\Support\Carbon::parse($selectedDate)->format('d M Y') }}
                </h2>
                <button type="submit" class="btn btn-sm btn-aplika-primary">Simpan absensi</button>
            </div>

            <div class="table-responsive">
                <table class="table table-aplika table-responsive-cards">
                    <thead>
                    <tr>
                        <th>NIS</th>
                        <th>Nama lengkap</th>
                        <th class="text-nowrap">Jam Masuk / Pulang</th>
                        <th class="col-w-status">Status</th>
                        <th class="col-w-note">Keterangan</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($students as $student)
                        @php
                            $existing = $existingMap[$student->id] ?? null;
                            $currentStatus = $existing?->status ?? \App\Models\Attendance::STATUS_PRESENT;
                        @endphp
                        <tr>
                            <td class="tabular-nums text-nowrap d-none d-md-table-cell">{{ $student->nis }}</td>
                            <td class="card-cell-title">
                                <div class="fw-semibold">{{ $student->full_name }}</div>
                                <div class="text-meta tabular-nums d-md-none">NIS {{ $student->nis }}</div>
                            </td>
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
                                <select name="entries[{{ $student->id }}][status]" class="form-select form-select-sm">
                                    @foreach($statusOptions as $val => $label)
                                        <option value="{{ $val }}" @selected($currentStatus === $val)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td data-label="Keterangan">
                                <input type="text" name="entries[{{ $student->id }}][notes]" value="{{ $existing?->notes }}" class="form-control form-control-sm" placeholder="Opsional">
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
