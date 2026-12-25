@extends('layouts.app')

@section('title', 'Jadwal pelajaran')

@section('content')
<div class="card card-aplika mb-3">
    <div class="card-body card-body-compact">
        <form method="GET" action="{{ route('school.schedules.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Semester</label>
                <select name="term_id" class="form-select form-select-sm">
                    @foreach($terms as $t)
                        <option value="{{ $t->id }}" @selected($selectedTermId === $t->id)>{{ $t->label }}{{ $t->is_active ? ' (Aktif)' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label">Kelas</label>
                <select name="class_id" class="form-select form-select-sm js-select2">
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}" @selected($selectedClassId === $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 col-lg-2">
                <button type="submit" class="btn btn-sm btn-aplika-secondary w-100">Tampilkan</button>
            </div>
        </form>
    </div>
</div>

@if(auth()->user()->isSchoolAdmin() && $selectedTermId && $selectedClassId)
    <div class="card card-aplika mb-3">
        <div class="card-header"><h2 class="aplika-section-title">Tambah sesi</h2></div>
        <div class="card-body">
            <form method="POST" action="{{ route('school.schedules.store') }}" class="row g-2 align-items-end">
                @csrf
                <input type="hidden" name="academic_term_id" value="{{ $selectedTermId }}">
                <input type="hidden" name="class_id" value="{{ $selectedClassId }}">
                <div class="col-6 col-md-2">
                    <label class="form-label">Hari</label>
                    <select name="day_of_week" class="form-select form-select-sm" required>
                        @foreach($days as $num => $lbl)
                            <option value="{{ $num }}">{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-3 col-md-2 col-xl-1">
                    <label class="form-label">Mulai</label>
                    <input type="text" name="start_time" inputmode="numeric" maxlength="5" pattern="^([01][0-9]|2[0-3]):[0-5][0-9]$" placeholder="07:00" title="Format 24 jam (HH:MM)" class="form-control form-control-sm tabular-nums js-time-24h" value="07:00" required>
                </div>
                <div class="col-3 col-md-2 col-xl-1">
                    <label class="form-label">Selesai</label>
                    <input type="text" name="end_time" inputmode="numeric" maxlength="5" pattern="^([01][0-9]|2[0-3]):[0-5][0-9]$" placeholder="08:30" title="Format 24 jam (HH:MM)" class="form-control form-control-sm tabular-nums js-time-24h" value="08:30" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Mata pelajaran</label>
                    <select name="subject_id" class="form-select form-select-sm" required>
                        @foreach($subjects as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 col-xl-2">
                    <label class="form-label">Guru</label>
                    <select name="teacher_id" class="form-select form-select-sm">
                        <option value="">-</option>
                        @foreach($teachers as $tch)
                            <option value="{{ $tch->id }}">{{ $tch->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-8 col-md-2 col-xl-2">
                    <label class="form-label">Ruang</label>
                    <input type="text" name="room" class="form-control form-control-sm" placeholder="R.101">
                </div>
                <div class="col-4 col-md-auto col-xl-1">
                    <button type="submit" class="btn btn-sm btn-aplika-primary w-100">Tambah</button>
                </div>
            </form>
        </div>
    </div>
@endif

@if($terms->isEmpty() || $classes->isEmpty() || $subjects->isEmpty())
    <div class="card card-aplika">
        <div class="card-body text-center py-5">
            <div class="fw-semibold mb-1">Data awal belum lengkap untuk menyusun jadwal</div>
            <div class="text-meta-sm mb-3">
                Pastikan sudah tersedia:
                <span class="{{ $terms->isNotEmpty() ? 'text-success' : 'text-danger fw-medium' }}">1. Semester</span> &rarr;
                <span class="{{ $classes->isNotEmpty() ? 'text-success' : 'text-danger fw-medium' }}">2. Kelas/Rombel</span> &rarr;
                <span class="{{ $subjects->isNotEmpty() ? 'text-success' : 'text-danger fw-medium' }}">3. Mata Pelajaran</span>.
            </div>
            @if(auth()->user()->isSchoolAdmin())
                <div class="d-flex justify-content-center flex-wrap gap-2">
                    <a href="{{ route('school.setup.index') }}" class="btn btn-sm btn-aplika-primary">
                        <i class="bi bi-magic me-1"></i> Buat Otomatis via Setup 1-Klik
                    </a>
                    <a href="{{ route('school.classes.index') }}" class="btn btn-sm btn-aplika-secondary">Kelola Kelas</a>
                    <a href="{{ route('school.subjects.index') }}" class="btn btn-sm btn-aplika-secondary">Kelola Mapel</a>
                </div>
            @endif
        </div>
    </div>
@else
    <div class="row g-3">
        @foreach($days as $num => $lbl)
            <div class="col-md-6 col-xl-4">
                <div class="schedule-day-card">
                    <div class="schedule-day-header">{{ $lbl }}</div>
                    @forelse($schedules->get($num, collect()) as $slot)
                        <div class="schedule-slot d-flex justify-content-between align-items-start gap-2">
                            <div class="min-w-0">
                                <div class="schedule-time">{{ $slot->start_time }} &ndash; {{ $slot->end_time }}</div>
                                <div class="fw-semibold">{{ $slot->subject?->name }}</div>
                                <div class="text-meta">
                                    {{ $slot->teacher?->full_name ?? '-' }}{{ $slot->room ? ' · '.$slot->room : '' }}
                                </div>
                            </div>
                            @if(auth()->user()->isSchoolAdmin())
                                <form method="POST" action="{{ route('school.schedules.destroy', $slot) }}" onsubmit="return confirm('Hapus sesi?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-ghost text-danger p-1" aria-label="Hapus sesi"><i class="bi bi-trash"></i></button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <div class="schedule-slot text-meta">Kosong</div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
