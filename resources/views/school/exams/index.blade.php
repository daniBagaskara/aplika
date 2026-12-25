@extends('layouts.app')

@section('title', 'Ujian & kartu')

@section('content')
<div class="row g-3">
    @if(auth()->user()->isSchoolAdmin())
        <div class="col-lg-4">
            <form method="POST" action="{{ route('school.exams.store') }}" class="card card-aplika">
                @csrf
                <div class="card-header"><h2 class="aplika-section-title">Buat event ujian</h2></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Semester</label>
                        <select name="academic_term_id" class="form-select" required>
                            @foreach($terms as $t)
                                <option value="{{ $t->id }}" @selected($t->is_active)>{{ $t->label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama ujian</label>
                        <input type="text" name="title" class="form-control" placeholder="UTS Ganjil 2026" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Jenis</label>
                            <select name="exam_type" class="form-select" required>
                                @foreach($typeOptions as $val => $lbl)
                                    <option value="{{ $val }}">{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Angkatan</label>
                            <input type="text" name="target_cohort_year" class="form-control tabular-nums" placeholder="Opsional">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Mulai</label>
                            <input type="date" name="start_date" class="form-control tabular-nums" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Selesai</label>
                            <input type="date" name="end_date" class="form-control tabular-nums" required>
                        </div>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="require_paid_bills" value="1" id="req_paid" @checked($school->require_paid_for_exam_card)>
                        <label class="form-check-label text-meta-sm" for="req_paid">Wajib bebas tunggakan SPP</label>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="is_published" value="1" id="exam_pub">
                        <label class="form-check-label text-meta-sm" for="exam_pub">Tampilkan di portal siswa</label>
                    </div>
                    <button type="submit" class="btn btn-aplika-primary w-100">Buat ujian</button>
                </div>
            </form>
        </div>
    @endif

    <div class="{{ auth()->user()->isSchoolAdmin() ? 'col-lg-8' : 'col-12' }}">
        <div class="card card-aplika">
            @if($events->isEmpty())
                <div class="card-body text-center py-5 text-meta-sm">Belum ada event ujian.</div>
            @else
                <div class="table-responsive d-none d-md-block">
                    <table class="table table-aplika">
                        <thead>
                        <tr>
                            <th>Ujian</th>
                            <th>Periode</th>
                            <th>Jadwal</th>
                            <th>Kartu</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($events as $ev)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $ev->title }}</div>
                                    <div class="text-meta">{{ $ev->typeLabel() }} &middot; {{ $ev->academicTerm?->label }}</div>
                                </td>
                                <td class="tabular-nums text-nowrap">{{ $ev->start_date->format('d M') }} &ndash; {{ $ev->end_date->format('d M Y') }}</td>
                                <td class="tabular-nums">{{ $ev->schedules_count }}</td>
                                <td class="tabular-nums">{{ $ev->cards_count }}</td>
                                <td>
                                    <span class="status-pill {{ $ev->is_published ? 'status-active' : 'status-neutral' }}">
                                        <span class="status-dot"></span><span>{{ $ev->is_published ? 'Terbit' : 'Draft' }}</span>
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('school.exams.show', $ev) }}" class="btn-ghost">Kelola</a>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="aplika-list-divider d-md-none">
                    @foreach($events as $ev)
                        <div class="aplika-list-row">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <div class="fw-semibold">{{ $ev->title }}</div>
                                    <div class="text-meta tabular-nums">{{ $ev->start_date->format('d M') }} &ndash; {{ $ev->end_date->format('d M Y') }}</div>
                                </div>
                                <span class="status-pill {{ $ev->is_published ? 'status-active' : 'status-neutral' }}">
                                    <span class="status-dot"></span><span>{{ $ev->is_published ? 'Terbit' : 'Draft' }}</span>
                                </span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-meta-sm tabular-nums">{{ $ev->schedules_count }} jadwal &middot; {{ $ev->cards_count }} kartu</span>
                                <a href="{{ route('school.exams.show', $ev) }}" class="btn-ghost">Kelola</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
