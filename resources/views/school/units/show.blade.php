@extends('layouts.app')

@section('title', $unit->name)

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle tabular-nums">{{ $unit->code }} &middot; Jenjang {{ $unit->level }}</div>
    <div class="d-flex gap-2">
        <a href="{{ route('school.units.index') }}" class="btn btn-aplika-secondary">Kembali</a>
        @if(auth()->user()->isSchoolAdmin())
            <a href="{{ route('school.units.edit', $unit) }}" class="btn btn-aplika-primary">Ubah unit</a>
        @endif
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-4">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-collection"></i><span>Rombel</span></div>
                <div class="kpi-value">{{ number_format($unit->academicClasses->count()) }}</div>
                <div class="kpi-meta">{{ $unit->head_name ?? 'Belum ada kepala unit' }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-mortarboard"></i><span>Siswa aktif</span></div>
                <div class="kpi-value">{{ number_format($studentsCount) }}</div>
                <div class="kpi-meta">Terdaftar di unit ini</div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-box-seam"></i><span>Aset inventaris</span></div>
                <div class="kpi-value">{{ number_format($unit->assets->count()) }}</div>
                <div class="kpi-meta">Jenis barang tercatat</div>
            </div>
        </div>
    </div>
</div>

<div class="card card-aplika">
    <div class="card-header"><h2 class="aplika-section-title">Rombel di unit ini</h2></div>
    @if($unit->academicClasses->isEmpty())
        <div class="card-body text-meta-sm">Belum ada rombel ditautkan.</div>
    @else
        <div class="table-responsive d-none d-md-block">
            <table class="table table-aplika">
                <thead>
                <tr>
                    <th>Rombel</th>
                    <th>Tingkat</th>
                    <th>Tahun ajaran</th>
                    <th>Siswa aktif</th>
                </tr>
                </thead>
                <tbody>
                @foreach($unit->academicClasses as $cls)
                    <tr>
                        <td class="fw-semibold">{{ $cls->name }}</td>
                        <td><span class="plan-tag">{{ $cls->level }}</span></td>
                        <td class="tabular-nums">{{ $cls->academic_year }}</td>
                        <td class="tabular-nums">{{ $cls->active_students_count }} siswa</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="aplika-list-divider d-md-none">
            @foreach($unit->academicClasses as $cls)
                <div class="aplika-list-row d-flex justify-content-between align-items-center gap-2">
                    <div>
                        <div class="fw-semibold">{{ $cls->name }}</div>
                        <div class="text-meta tabular-nums">TA {{ $cls->academic_year }} &middot; {{ $cls->active_students_count }} siswa</div>
                    </div>
                    <span class="plan-tag">{{ $cls->level }}</span>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
