@extends('layouts.app')

@section('title', 'Input nilai')

@section('content')
<div class="card card-aplika mb-3">
    <div class="card-body card-body-compact">
        <form method="GET" action="{{ route('school.grades.index') }}" class="row g-2 align-items-end">
            <div class="col-6 col-md-3">
                <label class="form-label">Semester</label>
                <select name="term_id" class="form-select form-select-sm">
                    @foreach($terms as $t)
                        <option value="{{ $t->id }}" @selected($selectedTermId === $t->id)>{{ $t->label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label">Kelas</label>
                <select name="class_id" class="form-select form-select-sm">
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}" @selected($selectedClassId === $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Mata pelajaran</label>
                <select name="subject_id" class="form-select form-select-sm">
                    @foreach($subjects as $s)
                        <option value="{{ $s->id }}" @selected($selectedSubjectId === $s->id)>{{ $s->code }} &mdash; {{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-sm btn-aplika-secondary w-100">Muat</button>
            </div>
        </form>
    </div>
</div>

@if($students->isEmpty() || ! $selectedTermId || ! $selectedSubjectId)
    <div class="card card-aplika">
        <div class="card-body text-center py-5 text-meta-sm">Pilih semester, kelas, dan mata pelajaran.</div>
    </div>
@else
    <form method="POST" action="{{ route('school.grades.store') }}" class="card card-aplika">
        @csrf
        <input type="hidden" name="academic_term_id" value="{{ $selectedTermId }}">
        <input type="hidden" name="class_id" value="{{ $selectedClassId }}">
        <input type="hidden" name="subject_id" value="{{ $selectedSubjectId }}">

        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <h2 class="aplika-section-title">Daftar nilai</h2>
                @if($activeTemplate)
                    <span class="plan-tag tabular-nums">
                        Bobot {{ $activeTemplate->weight_assignment }}/{{ $activeTemplate->weight_midterm }}/{{ $activeTemplate->weight_final }}
                    </span>
                @endif
            </div>
            <button type="submit" class="btn btn-sm btn-aplika-primary">Simpan nilai</button>
        </div>

        <div class="table-responsive">
            <table class="table table-aplika table-responsive-cards">
                <thead>
                <tr>
                    <th>NIS</th>
                    <th>Nama</th>
                    <th class="col-w-score">Tugas</th>
                    <th class="col-w-score">UTS</th>
                    <th class="col-w-score">UAS</th>
                    <th class="col-w-score">Ketr.</th>
                    <th class="col-w-score-final">Akhir</th>
                    <th>Catatan capaian</th>
                </tr>
                </thead>
                <tbody>
                @foreach($students as $st)
                    @php $g = $existingGrades->get($st->id); @endphp
                    <tr>
                        <td class="tabular-nums d-none d-md-table-cell">{{ $st->nis }}</td>
                        <td class="card-cell-title">
                            <div class="fw-semibold">{{ $st->full_name }}</div>
                            <div class="text-meta tabular-nums d-md-none">NIS {{ $st->nis }}</div>
                        </td>
                        <td data-label="Tugas">
                            <input type="number" step="0.01" min="0" max="100" name="grades[{{ $st->id }}][assignment_score]" value="{{ $g?->assignment_score }}" class="form-control form-control-sm tabular-nums">
                        </td>
                        <td data-label="UTS">
                            <input type="number" step="0.01" min="0" max="100" name="grades[{{ $st->id }}][midterm_score]" value="{{ $g?->midterm_score }}" class="form-control form-control-sm tabular-nums">
                        </td>
                        <td data-label="UAS">
                            <input type="number" step="0.01" min="0" max="100" name="grades[{{ $st->id }}][final_score]" value="{{ $g?->final_score }}" class="form-control form-control-sm tabular-nums">
                        </td>
                        <td data-label="Keterampilan">
                            <input type="number" step="0.01" min="0" max="100" name="grades[{{ $st->id }}][skill_score]" value="{{ $g?->skill_score }}" class="form-control form-control-sm tabular-nums">
                        </td>
                        <td class="tabular-nums text-nowrap" data-label="Nilai akhir">
                            @if($g?->final_numeric !== null)
                                <span>
                                    <strong>{{ number_format((float) $g->final_numeric, 1) }}</strong>
                                    <span class="plan-tag ms-1">{{ $g->predicate }}</span>
                                </span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td data-label="Catatan">
                            <input type="text" name="grades[{{ $st->id }}][competency_note]" value="{{ $g?->competency_note }}" class="form-control form-control-sm" placeholder="Capaian singkat">
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="card-body border-top d-flex justify-content-end">
            <button type="submit" class="btn btn-aplika-primary">Simpan nilai</button>
        </div>
    </form>
@endif
@endsection
