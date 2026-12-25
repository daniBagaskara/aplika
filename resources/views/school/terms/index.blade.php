@extends('layouts.app')

@section('title', 'Semester')

@section('content')
<div class="row g-3">
    @if(auth()->user()->isSchoolAdmin())
        <div class="col-lg-4">
            <form method="POST" action="{{ route('school.terms.store') }}" class="card card-aplika">
                @csrf
                <div class="card-header"><h2 class="aplika-section-title">Tambah semester</h2></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Tahun ajaran</label>
                        <input type="text" name="academic_year" value="{{ old('academic_year', auth()->user()->school->active_academic_year) }}" class="form-control tabular-nums" placeholder="2026/2027" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Semester</label>
                        <select name="semester" class="form-select" required>
                            <option value="ganjil">Ganjil</option>
                            <option value="genap">Genap</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Mulai</label>
                            <input type="date" name="start_date" class="form-control tabular-nums">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Selesai</label>
                            <input type="date" name="end_date" class="form-control tabular-nums">
                        </div>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="term_active" checked>
                        <label class="form-check-label text-meta-sm" for="term_active">Jadikan semester aktif</label>
                    </div>
                    <button type="submit" class="btn btn-aplika-primary w-100">Simpan semester</button>
                </div>
            </form>
        </div>
    @endif

    <div class="{{ auth()->user()->isSchoolAdmin() ? 'col-lg-8' : 'col-12' }}">
        <div class="card card-aplika">
            @if($terms->isEmpty())
                <div class="card-body text-center py-5 text-meta-sm">Belum ada semester.</div>
            @else
                <div class="table-responsive d-none d-md-block">
                    <table class="table table-aplika">
                        <thead>
                        <tr>
                            <th>Semester</th>
                            <th>Periode</th>
                            <th>Status</th>
                            @if(auth()->user()->isSchoolAdmin())<th class="text-end">Aksi</th>@endif
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($terms as $term)
                            <tr>
                                <td class="fw-semibold">{{ $term->label }}</td>
                                <td class="tabular-nums text-muted">
                                    {{ $term->start_date?->format('d M Y') ?? '-' }} &ndash; {{ $term->end_date?->format('d M Y') ?? '-' }}
                                </td>
                                <td>
                                    @if($term->is_active)
                                        <span class="status-pill status-active"><span class="status-dot"></span><span>Aktif</span></span>
                                    @else
                                        <span class="status-pill status-neutral"><span class="status-dot"></span><span>Arsip</span></span>
                                    @endif
                                </td>
                                @if(auth()->user()->isSchoolAdmin())
                                    <td class="text-end text-nowrap">
                                        @unless($term->is_active)
                                            <form method="POST" action="{{ route('school.terms.activate', $term) }}" class="d-inline">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="btn-ghost text-aplika-primary">Aktifkan</button>
                                            </form>
                                            <form method="POST" action="{{ route('school.terms.destroy', $term) }}" class="d-inline" onsubmit="return confirm('Hapus semester?');">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn-ghost text-danger">Hapus</button>
                                            </form>
                                        @endunless
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="aplika-list-divider d-md-none">
                    @foreach($terms as $term)
                        <div class="aplika-list-row">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                <div>
                                    <div class="fw-semibold">{{ $term->label }}</div>
                                    <div class="text-meta tabular-nums">{{ $term->start_date?->format('d M Y') ?? '-' }} &ndash; {{ $term->end_date?->format('d M Y') ?? '-' }}</div>
                                </div>
                                <span class="status-pill {{ $term->is_active ? 'status-active' : 'status-neutral' }}">
                                    <span class="status-dot"></span><span>{{ $term->is_active ? 'Aktif' : 'Arsip' }}</span>
                                </span>
                            </div>
                            @if(auth()->user()->isSchoolAdmin() && ! $term->is_active)
                                <div class="aplika-mobile-actions justify-content-end pt-1">
                                    <form method="POST" action="{{ route('school.terms.activate', $term) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="btn-ghost text-aplika-primary">Aktifkan</button>
                                    </form>
                                    <form method="POST" action="{{ route('school.terms.destroy', $term) }}" onsubmit="return confirm('Hapus semester?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-ghost text-danger">Hapus</button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
