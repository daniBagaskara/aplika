@extends('layouts.app')

@section('title', 'Data siswa')

@section('content')
@php
    $statusMap = [
        'active' => ['class' => 'status-active', 'label' => 'Aktif'],
        'graduated' => ['class' => 'status-neutral', 'label' => 'Lulus'],
        'moved' => ['class' => 'status-warning', 'label' => 'Pindah'],
        'inactive' => ['class' => 'status-danger', 'label' => 'Nonaktif'],
    ];
@endphp

<div class="aplika-action-row">
    <form method="GET" action="{{ route('school.students.index') }}" class="d-flex flex-wrap gap-2 align-items-center">
        <select name="cohort_year" class="form-select form-select-sm filter-select-auto" onchange="this.form.submit()">
            <option value="">Semua angkatan</option>
            @foreach($cohorts as $ch)
                <option value="{{ $ch }}" @selected($cohortYear === $ch)>Angkatan {{ $ch }}</option>
            @endforeach
        </select>
        <select name="class_id" class="form-select form-select-sm filter-select-auto" onchange="this.form.submit()">
            <option value="">Semua kelas</option>
            @foreach($classes as $c)
                <option value="{{ $c->id }}" @selected($classId === $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
        <select name="status" class="form-select form-select-sm filter-select-auto" onchange="this.form.submit()">
            <option value="">Semua status</option>
            <option value="active" @selected($statusFilter === 'active')>Aktif</option>
            <option value="graduated" @selected($statusFilter === 'graduated')>Lulus</option>
            <option value="moved" @selected($statusFilter === 'moved')>Pindah</option>
            <option value="inactive" @selected($statusFilter === 'inactive')>Nonaktif</option>
        </select>
        <span class="plan-tag tabular-nums">{{ $usage['students_used'] }} aktif &middot; {{ $usage['students_archived'] }} arsip</span>
    </form>
    <div class="d-flex flex-wrap gap-2">
        @if(auth()->user()->hasRole('school_admin', 'principal'))
            <div class="dropdown">
                <button class="btn btn-aplika-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-download me-1"></i> Ekspor
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('school.students.export', ['format' => 'xlsx']) }}">Excel (.xlsx)</a></li>
                    <li><a class="dropdown-item" href="{{ route('school.students.export', ['format' => 'csv']) }}">CSV (.csv)</a></li>
                </ul>
            </div>
        @endif

        @if(auth()->user()->isSchoolAdmin())
            <a href="{{ route('school.students.import.form') }}" class="btn btn-aplika-secondary">
                <i class="bi bi-upload me-1"></i> Impor
            </a>
            <a href="{{ route('school.students.promotion.form') }}" class="btn btn-aplika-secondary">
                <i class="bi bi-arrow-up-right-circle me-1"></i> Kenaikan kelas
            </a>
            <a href="{{ route('school.students.create') }}" class="btn btn-aplika-primary">
                <i class="bi bi-plus-lg me-1"></i> Tambah siswa
            </a>
        @endif
    </div>
</div>

<div class="card card-aplika">
    @if($students->isEmpty())
        <div class="card-body text-center py-5">
            <div class="text-meta-sm mb-3">Belum ada data siswa terdaftar.</div>
            @if(auth()->user()->isSchoolAdmin())
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <a href="{{ route('school.students.create') }}" class="btn btn-aplika-primary">Tambah siswa</a>
                    <a href="{{ route('school.students.import.form') }}" class="btn btn-aplika-secondary">Impor Excel / CSV</a>
                </div>
            @endif
        </div>
    @else
        <div class="table-responsive d-none d-md-block">
            <table class="table table-aplika js-datatable">
                <thead>
                <tr>
                    <th>NIS / NISN</th>
                    <th>Nama lengkap</th>
                    <th>L/P</th>
                    <th>Rombel</th>
                    <th>Orang tua</th>
                    <th>Status</th>
                    <th class="text-end no-sort">Aksi</th>
                </tr>
                </thead>
                <tbody>
                @foreach($students as $student)
                    @php
                        $st = $statusMap[$student->status] ?? ['class' => 'status-neutral', 'label' => ucfirst($student->status)];
                    @endphp
                    <tr>
                        <td class="tabular-nums text-nowrap">
                            <div class="fw-semibold">{{ $student->nis }}</div>
                            <div class="text-meta">{{ $student->nisn ?? '-' }}</div>
                        </td>
                        <td class="fw-semibold">{{ $student->full_name }}</td>
                        <td>{{ $student->gender }}</td>
                        <td>
                            @if($student->academicClass)
                                <span class="plan-tag">{{ $student->academicClass->name }}</span>
                            @else
                                <span class="text-muted">Belum ada</span>
                            @endif
                        </td>
                        <td>
                            <div>{{ $student->parent_name ?? '-' }}</div>
                            @if($student->parent_phone)
                                <div class="text-meta tabular-nums">{{ $student->parent_phone }}</div>
                            @endif
                        </td>
                        <td class="text-nowrap">
                            <span class="status-pill {{ $st['class'] }}">
                                <span class="status-dot"></span>
                                <span>{{ $st['label'] }}</span>
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('school.students.show', $student) }}" class="btn-ghost">Detail</a>
                            @if(auth()->user()->isSchoolAdmin())
                                <a href="{{ route('school.students.edit', $student) }}" class="btn-ghost">Ubah</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="aplika-list-divider d-md-none">
            @foreach($students as $student)
                @php
                    $st = $statusMap[$student->status] ?? ['class' => 'status-neutral', 'label' => ucfirst($student->status)];
                @endphp
                <div class="aplika-list-row">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <div class="min-w-0">
                            <div class="fw-semibold text-truncate">{{ $student->full_name }}</div>
                            <div class="text-meta tabular-nums">NIS {{ $student->nis }} &middot; {{ $student->gender }}</div>
                        </div>
                        <span class="status-pill {{ $st['class'] }}">
                            <span class="status-dot"></span>
                            <span>{{ $st['label'] }}</span>
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-1">
                        <span class="text-meta-sm">{{ $student->academicClass?->name ?? 'Belum ada rombel' }}</span>
                        <div class="aplika-mobile-actions">
                            <a href="{{ route('school.students.show', $student) }}" class="btn-ghost">Detail</a>
                            @if(auth()->user()->isSchoolAdmin())
                                <a href="{{ route('school.students.edit', $student) }}" class="btn-ghost">Ubah</a>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
