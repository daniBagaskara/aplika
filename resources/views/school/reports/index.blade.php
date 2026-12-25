@extends('layouts.app')

@section('title', 'Raport')

@section('content')
<div class="row g-3 mb-3">
    <div class="col-lg-5">
        <form method="GET" action="{{ route('school.reports.index') }}" class="card card-aplika h-100">
            <div class="card-header"><h2 class="aplika-section-title">Filter</h2></div>
            <div class="card-body row g-2 align-items-end">
                <div class="col-5">
                    <label class="form-label">Semester</label>
                    <select name="term_id" class="form-select form-select-sm">
                        @foreach($terms as $t)
                            <option value="{{ $t->id }}" @selected($selectedTermId === $t->id)>{{ $t->label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-4">
                    <label class="form-label">Kelas</label>
                    <select name="class_id" class="form-select form-select-sm">
                        <option value="">Semua</option>
                        @foreach($classes as $c)
                            <option value="{{ $c->id }}" @selected($selectedClassId === $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-3">
                    <button type="submit" class="btn btn-sm btn-aplika-secondary w-100">Muat</button>
                </div>
            </div>
        </form>
    </div>

    @if(auth()->user()->isSchoolAdmin())
        <div class="col-lg-7">
            <form method="POST" action="{{ route('school.reports.generate') }}" class="card card-aplika h-100">
                @csrf
                <div class="card-header"><h2 class="aplika-section-title">Buat draft raport kelas</h2></div>
                <div class="card-body row g-2 align-items-end">
                    <div class="col-sm-3">
                        <label class="form-label">Semester</label>
                        <select name="academic_term_id" class="form-select form-select-sm" required>
                            @foreach($terms as $t)
                                <option value="{{ $t->id }}" @selected($selectedTermId === $t->id)>{{ $t->label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-3">
                        <label class="form-label">Kelas</label>
                        <select name="class_id" class="form-select form-select-sm" required>
                            @foreach($classes as $c)
                                <option value="{{ $c->id }}" @selected($selectedClassId === $c->id)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-3">
                        <label class="form-label">Template</label>
                        <select name="report_template_id" class="form-select form-select-sm" required>
                            @foreach($templates as $tpl)
                                <option value="{{ $tpl->id }}">{{ $tpl->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-3">
                        <button type="submit" class="btn btn-sm btn-aplika-primary w-100">Buat draft</button>
                    </div>
                </div>
            </form>
        </div>
    @endif
</div>

@if(auth()->user()->isSchoolAdmin() && $selectedTermId && $selectedClassId && $reportCards->isNotEmpty())
    <div class="mb-3 d-flex justify-content-end">
        <form method="POST" action="{{ route('school.reports.publish-class') }}">
            @csrf
            <input type="hidden" name="academic_term_id" value="{{ $selectedTermId }}">
            <input type="hidden" name="class_id" value="{{ $selectedClassId }}">
            <button type="submit" class="btn btn-sm btn-aplika-primary">Terbitkan semua raport kelas</button>
        </form>
    </div>
@endif

<div class="card card-aplika">
    @if($reportCards->isEmpty())
        <div class="card-body text-center py-5 text-meta-sm">Belum ada raport. Buat draft dari nilai kelas.</div>
    @else
        <div class="table-responsive d-none d-md-block">
            <table class="table table-aplika">
                <thead>
                <tr>
                    <th>Siswa</th>
                    <th>Kelas</th>
                    <th>Template</th>
                    <th>Rata-rata</th>
                    <th>Peringkat</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
                </thead>
                <tbody>
                @foreach($reportCards as $rc)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $rc->student?->full_name }}</div>
                            <div class="text-meta tabular-nums">{{ $rc->student?->nis }}</div>
                        </td>
                        <td>{{ $rc->academicClass?->name ?? '-' }}</td>
                        <td><span class="plan-tag">{{ $rc->template?->name }}</span></td>
                        <td class="tabular-nums fw-semibold">{{ $rc->average_score !== null ? number_format((float) $rc->average_score, 1) : '-' }}</td>
                        <td class="tabular-nums">{{ $rc->class_rank ? '#'.$rc->class_rank : '-' }}</td>
                        <td>
                            <span class="status-pill {{ $rc->isPublished() ? 'status-active' : 'status-warning' }}">
                                <span class="status-dot"></span><span>{{ $rc->isPublished() ? 'Terbit' : 'Draft' }}</span>
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('school.reports.pdf', $rc) }}" target="_blank" class="btn-ghost">PDF</a>
                            @unless($rc->isPublished())
                                <form method="POST" action="{{ route('school.reports.update', $rc) }}" class="d-inline">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="published">
                                    <button type="submit" class="btn-ghost text-success">Terbitkan</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="aplika-list-divider d-md-none">
            @foreach($reportCards as $rc)
                <div class="aplika-list-row">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <div class="fw-semibold">{{ $rc->student?->full_name }}</div>
                            <div class="text-meta tabular-nums">{{ $rc->student?->nis }} &middot; {{ $rc->academicClass?->name ?? '-' }}</div>
                        </div>
                        <span class="status-pill {{ $rc->isPublished() ? 'status-active' : 'status-warning' }}">
                            <span class="status-dot"></span><span>{{ $rc->isPublished() ? 'Terbit' : 'Draft' }}</span>
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-meta-sm tabular-nums">
                            Rata-rata <strong class="text-dark">{{ $rc->average_score !== null ? number_format((float) $rc->average_score, 1) : '-' }}</strong>
                            @if($rc->class_rank) &middot; #{{ $rc->class_rank }} @endif
                        </span>
                        <div class="aplika-mobile-actions">
                            <a href="{{ route('school.reports.pdf', $rc) }}" target="_blank" class="btn-ghost">PDF</a>
                            @unless($rc->isPublished())
                                <form method="POST" action="{{ route('school.reports.update', $rc) }}" class="d-inline">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="published">
                                    <button type="submit" class="btn-ghost text-success">Terbitkan</button>
                                </form>
                            @endunless
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
