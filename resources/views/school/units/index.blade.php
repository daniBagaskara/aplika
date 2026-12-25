@extends('layouts.app')

@section('title', 'Multi-unit')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Unit atau jenjang pendidikan di bawah yayasan.</div>
    @if(auth()->user()->isSchoolAdmin())
        <a href="{{ route('school.units.create') }}" class="btn btn-aplika-primary">
            <i class="bi bi-plus-lg me-1"></i> Tambah unit
        </a>
    @endif
</div>

<div class="card card-aplika">
    @if($units->isEmpty())
        <div class="card-body text-center py-5">
            <div class="text-meta-sm mb-3">Belum ada unit jenjang terdaftar.</div>
            @if(auth()->user()->isSchoolAdmin())
                <a href="{{ route('school.units.create') }}" class="btn btn-aplika-primary">Tambah unit</a>
            @endif
        </div>
    @else
        <div class="table-responsive d-none d-md-block">
            <table class="table table-aplika js-datatable">
                <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama unit</th>
                    <th>Jenjang</th>
                    <th>Kepala unit</th>
                    <th>Rombel / siswa</th>
                    <th>Status</th>
                    <th class="text-end no-sort">Aksi</th>
                </tr>
                </thead>
                <tbody>
                @foreach($units as $unit)
                    <tr>
                        <td class="fw-semibold tabular-nums text-nowrap">{{ $unit->code }}</td>
                        <td class="fw-semibold">{{ $unit->name }}</td>
                        <td><span class="plan-tag">{{ $unit->level }}</span></td>
                        <td>{{ $unit->head_name ?? '-' }}</td>
                        <td class="tabular-nums text-nowrap">{{ $unit->academic_classes_count }} rombel &middot; {{ $unit->active_students_count }} siswa</td>
                        <td class="text-nowrap">
                            <span class="status-pill {{ $unit->is_active ? 'status-active' : 'status-neutral' }}">
                                <span class="status-dot"></span>
                                <span>{{ $unit->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('school.units.show', $unit) }}" class="btn-ghost">Detail</a>
                            @if(auth()->user()->isSchoolAdmin())
                                <a href="{{ route('school.units.edit', $unit) }}" class="btn-ghost">Ubah</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="aplika-list-divider d-md-none">
            @foreach($units as $unit)
                <div class="aplika-list-row">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <div>
                            <div class="fw-semibold">{{ $unit->name }}</div>
                            <div class="text-meta tabular-nums">{{ $unit->code }} &middot; {{ $unit->level }}</div>
                        </div>
                        <span class="status-pill {{ $unit->is_active ? 'status-active' : 'status-neutral' }}">
                            <span class="status-dot"></span>
                            <span>{{ $unit->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-1">
                        <span class="text-meta-sm tabular-nums">{{ $unit->academic_classes_count }} rombel &middot; {{ $unit->active_students_count }} siswa</span>
                        <div class="aplika-mobile-actions">
                            <a href="{{ route('school.units.show', $unit) }}" class="btn-ghost">Detail</a>
                            @if(auth()->user()->isSchoolAdmin())
                                <a href="{{ route('school.units.edit', $unit) }}" class="btn-ghost">Ubah</a>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
