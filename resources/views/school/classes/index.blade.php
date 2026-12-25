@extends('layouts.app')

@section('title', 'Kelas / Rombel')

@section('content')
<div class="aplika-action-row">
    <form method="GET" action="{{ route('school.classes.index') }}" class="d-flex flex-wrap gap-2 align-items-center">
        <select name="cohort_year" class="form-select form-select-sm filter-select-auto" onchange="this.form.submit()">
            <option value="">Semua angkatan</option>
            @foreach($cohorts as $ch)
                <option value="{{ $ch }}" @selected($cohortYear === $ch)>Angkatan {{ $ch }}</option>
            @endforeach
        </select>
        <select name="class_category_id" class="form-select form-select-sm filter-select-auto" onchange="this.form.submit()">
            <option value="">Semua kategori</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}" @selected($categoryId === $cat->id)>{{ $cat->name }}</option>
            @endforeach
        </select>
    </form>
    @if(auth()->user()->isSchoolAdmin())
        <div class="d-flex gap-2">
            <a href="{{ route('school.class-categories.index') }}" class="btn btn-aplika-secondary">Kategori</a>
            <a href="{{ route('school.classes.create') }}" class="btn btn-aplika-primary"><i class="bi bi-plus-lg me-1"></i>Tambah kelas</a>
        </div>
    @endif
</div>

<div class="card card-aplika">
    @if($classes->isEmpty())
        <div class="card-body text-center py-5">
            <div class="text-meta-sm mb-3">Belum ada kelas terdaftar.</div>
            @if(auth()->user()->isSchoolAdmin())
                <a href="{{ route('school.classes.create') }}" class="btn btn-aplika-primary">Tambah kelas</a>
            @endif
        </div>
    @else
        <div class="table-responsive d-none d-md-block">
            <table class="table table-aplika js-datatable">
                <thead>
                <tr>
                    <th>Kelas</th>
                    <th>Tingkat</th>
                    <th>Angkatan</th>
                    <th>Kategori</th>
                    <th>Wali kelas</th>
                    <th>TA</th>
                    <th>Siswa</th>
                    @if(auth()->user()->isSchoolAdmin())
                        <th class="text-end no-sort">Aksi</th>
                    @endif
                </tr>
                </thead>
                <tbody>
                @foreach($classes as $class)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $class->name }}</div>
                            @if($class->unit)
                                <div class="text-meta">{{ $class->unit->name }}</div>
                            @endif
                        </td>
                        <td><span class="plan-tag">{{ $class->level }}</span></td>
                        <td class="tabular-nums">{{ $class->cohort_year ?? '-' }}</td>
                        <td>{{ $class->classCategory?->name ?? $class->category ?? '-' }}</td>
                        <td>{{ $class->homeroomTeacher?->full_name ?? '-' }}</td>
                        <td class="tabular-nums">{{ $class->academic_year }}</td>
                        <td class="tabular-nums">{{ $class->active_students_count }}{{ $class->capacity ? '/'.$class->capacity : '' }}</td>
                        @if(auth()->user()->isSchoolAdmin())
                            <td class="text-end text-nowrap">
                                <a href="{{ route('school.classes.edit', $class) }}" class="btn-ghost">Ubah</a>
                                <form method="POST" action="{{ route('school.classes.destroy', $class) }}" class="d-inline" onsubmit="return confirm('Hapus kelas {{ $class->name }}?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-ghost text-danger">Hapus</button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="aplika-list-divider d-md-none">
            @foreach($classes as $class)
                <div class="aplika-list-row">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <div class="fw-semibold">{{ $class->name }}</div>
                            <div class="text-meta tabular-nums">
                                {{ $class->classCategory?->name ?? $class->category ?? '-' }} &middot; TA {{ $class->academic_year }}
                            </div>
                        </div>
                        <span class="plan-tag">{{ $class->level }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-meta-sm tabular-nums">
                            {{ $class->active_students_count }}{{ $class->capacity ? '/'.$class->capacity : '' }} siswa &middot; {{ $class->homeroomTeacher?->full_name ?? 'Tanpa wali' }}
                        </span>
                        @if(auth()->user()->isSchoolAdmin())
                            <div class="aplika-mobile-actions">
                                <a href="{{ route('school.classes.edit', $class) }}" class="btn-ghost">Ubah</a>
                                <form method="POST" action="{{ route('school.classes.destroy', $class) }}" class="d-inline" onsubmit="return confirm('Hapus kelas {{ $class->name }}?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-ghost text-danger">Hapus</button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
