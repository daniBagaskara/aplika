@extends('layouts.app')

@section('title', 'Kalender pendidikan')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Atur hari libur nasional, libur semester, libur khusus, dan agenda ujian agar perhitungan hari efektif absensi selalu akurat.</div>
    <div class="d-flex gap-2">
        <a href="{{ route('school.terms.index') }}" class="btn btn-sm btn-aplika-secondary">
            <i class="bi bi-calendar3 me-1"></i> Semester
        </a>
        @if(auth()->user()->isSchoolAdmin())
            <a href="{{ route('school.settings.edit') }}" class="btn btn-sm btn-aplika-secondary">
                <i class="bi bi-gear me-1"></i> Hari &amp; Jam Sekolah
            </a>
        @endif
    </div>
</div>

<div class="row g-3">
    @if(auth()->user()->isSchoolAdmin())
        <div class="col-lg-4">
            <div class="card card-aplika">
                <div class="card-header">
                    <h2 class="aplika-section-title">Tambah agenda / hari libur</h2>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('school.calendar.store') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Judul agenda / libur <span class="text-danger">*</span></label>
                            <input type="text" name="title" value="{{ old('title') }}" class="form-control form-control-sm" placeholder="Mis. Libur Semester Ganjil" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Jenis agenda <span class="text-danger">*</span></label>
                            <select name="type" class="form-select form-select-sm" required>
                                @foreach($typeOptions as $key => $label)
                                    <option value="{{ $key }}" @selected(old('type') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Berlaku untuk <span class="text-danger">*</span></label>
                            <select name="target_scope" class="form-select form-select-sm" required>
                                @foreach($scopeOptions as $key => $label)
                                    <option value="{{ $key }}" @selected(old('target_scope', 'all') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label">Mulai <span class="text-danger">*</span></label>
                                <input type="date" name="start_date" value="{{ old('start_date', now()->toDateString()) }}" class="form-control form-control-sm tabular-nums" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Sampai <span class="text-danger">*</span></label>
                                <input type="date" name="end_date" value="{{ old('end_date', now()->toDateString()) }}" class="form-control form-control-sm tabular-nums" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Semester terkait</label>
                            <select name="academic_term_id" class="form-select form-select-sm">
                                <option value="">Otomatis ({{ $activeTerm?->label ?? 'Semester aktif' }})</option>
                                @foreach($terms as $term)
                                    <option value="{{ $term->id }}" @selected((int) old('academic_term_id') === $term->id)>{{ $term->label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="is_day_off" id="is_day_off" value="1" @checked(old('is_day_off', true))>
                            <label class="form-check-label small fw-medium" for="is_day_off">
                                Tandai sebagai hari libur (tidak wajib absen)
                            </label>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Catatan</label>
                            <input type="text" name="notes" value="{{ old('notes') }}" class="form-control form-control-sm" placeholder="Opsional">
                        </div>
                        <button type="submit" class="btn btn-sm btn-aplika-primary w-100">Simpan ke kalender</button>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <div class="{{ auth()->user()->isSchoolAdmin() ? 'col-lg-8' : 'col-12' }}">
        <div class="card card-aplika mb-3">
            <div class="card-body card-body-compact">
                <form method="GET" action="{{ route('school.calendar.index') }}" class="row g-2 align-items-end">
                    <div class="col-6 col-md-4">
                        <label class="form-label">Tahun</label>
                        <input type="number" name="year" value="{{ $selectedYear }}" min="2020" max="2035" class="form-control form-control-sm tabular-nums">
                    </div>
                    <div class="col-6 col-md-5">
                        <label class="form-label">Atau filter semester</label>
                        <select name="term_id" class="form-select form-select-sm">
                            <option value="">Semua semester di tahun {{ $selectedYear }}</option>
                            @foreach($terms as $term)
                                <option value="{{ $term->id }}" @selected((int) $selectedTermId === $term->id)>{{ $term->label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-sm btn-aplika-secondary w-100">Tampilkan</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card card-aplika">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="aplika-section-title">Daftar hari libur &amp; agenda</h2>
                <span class="plan-tag tabular-nums">{{ $holidays->count() }} agenda</span>
            </div>
            @if($holidays->isEmpty())
                <div class="card-body text-center py-5 text-meta-sm">
                    Belum ada agenda kalender pendidikan untuk periode ini.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-aplika table-responsive-cards mb-0">
                        <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Agenda</th>
                            <th>Berlaku</th>
                            <th>Status</th>
                            @if(auth()->user()->isSchoolAdmin())
                                <th class="text-end">Aksi</th>
                            @endif
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($holidays as $item)
                            <tr>
                                <td class="tabular-nums text-nowrap">
                                    {{ $item->start_date->format('d M Y') }}
                                    @if(! $item->start_date->isSameDay($item->end_date))
                                        &ndash; {{ $item->end_date->format('d M Y') }}
                                    @endif
                                </td>
                                <td class="card-cell-title">
                                    <div class="fw-semibold">{{ $item->title }}</div>
                                    <div class="text-meta">{{ $item->typeLabel() }}{{ $item->notes ? ' · '.$item->notes : '' }}</div>
                                </td>
                                <td data-label="Berlaku"><span class="plan-tag">{{ $item->scopeLabel() }}</span></td>
                                <td data-label="Status">
                                    <span class="status-pill {{ $item->is_day_off ? 'status-warning' : 'status-active' }}">
                                        <span class="status-dot"></span><span>{{ $item->is_day_off ? 'Libur' : 'Aktif' }}</span>
                                    </span>
                                </td>
                                @if(auth()->user()->isSchoolAdmin())
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('school.calendar.destroy', $item) }}" onsubmit="return confirm('Hapus agenda ini?');" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-aplika-secondary text-danger">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
