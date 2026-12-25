@extends('layouts.student')

@section('title', 'Rekap nilai')

@section('content')
<div class="aplika-action-row">
    <form method="GET" action="{{ route('student.grades') }}" class="d-flex gap-2">
        <select name="term_id" class="form-select form-select-sm filter-select-auto" onchange="this.form.submit()">
            @foreach($terms as $t)
                <option value="{{ $t->id }}" @selected($selectedTermId === $t->id)>{{ $t->label }}</option>
            @endforeach
        </select>
    </form>
    <div class="d-flex flex-wrap align-items-center gap-2">
        @if($avgScore !== null)
            <span class="plan-tag tabular-nums">Rata-rata <strong>{{ number_format((float) $avgScore, 1) }}</strong></span>
        @endif
        @if($publishedReport)
            <a href="{{ route('student.reports.pdf', $publishedReport) }}" target="_blank" class="btn btn-sm btn-aplika-primary">
                <i class="bi bi-file-earmark-pdf me-1"></i>Unduh raport
            </a>
        @endif
    </div>
</div>

<div class="card card-aplika mb-4">
    @if($grades->isEmpty())
        <div class="card-body text-center py-5 text-meta-sm">Belum ada nilai untuk semester ini.</div>
    @else
        <div class="table-responsive d-none d-md-block">
            <table class="table table-aplika">
                <thead>
                <tr>
                    <th>Mata pelajaran</th>
                    <th class="text-center">KKM</th>
                    <th class="text-center">Tugas</th>
                    <th class="text-center">UTS</th>
                    <th class="text-center">UAS</th>
                    <th class="text-center">Akhir</th>
                    <th class="text-center">Predikat</th>
                </tr>
                </thead>
                <tbody>
                @foreach($grades as $g)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $g->subject?->name }}</div>
                            @if($g->competency_note)
                                <div class="text-meta">{{ $g->competency_note }}</div>
                            @endif
                        </td>
                        <td class="text-center tabular-nums text-muted">{{ number_format((float) ($g->subject?->kkm ?? 75), 0) }}</td>
                        <td class="text-center tabular-nums">{{ $g->assignment_score !== null ? number_format((float) $g->assignment_score, 0) : '-' }}</td>
                        <td class="text-center tabular-nums">{{ $g->midterm_score !== null ? number_format((float) $g->midterm_score, 0) : '-' }}</td>
                        <td class="text-center tabular-nums">{{ $g->final_score !== null ? number_format((float) $g->final_score, 0) : '-' }}</td>
                        <td class="text-center tabular-nums fw-bold">{{ $g->final_numeric !== null ? number_format((float) $g->final_numeric, 1) : '-' }}</td>
                        <td class="text-center"><span class="plan-tag">{{ $g->predicate ?? '-' }}</span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="aplika-list-divider d-md-none">
            @foreach($grades as $g)
                <div class="aplika-list-row">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div class="min-w-0">
                            <div class="fw-semibold">{{ $g->subject?->name }}</div>
                            @if($g->competency_note)
                                <div class="text-meta">{{ $g->competency_note }}</div>
                            @endif
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-shrink-0 tabular-nums">
                            <strong class="fs-6">{{ $g->final_numeric !== null ? number_format((float) $g->final_numeric, 1) : '-' }}</strong>
                            <span class="plan-tag">{{ $g->predicate ?? '-' }}</span>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-3 text-meta tabular-nums">
                        <span>KKM {{ number_format((float) ($g->subject?->kkm ?? 75), 0) }}</span>
                        <span>Tugas {{ $g->assignment_score !== null ? number_format((float) $g->assignment_score, 0) : '-' }}</span>
                        <span>UTS {{ $g->midterm_score !== null ? number_format((float) $g->midterm_score, 0) : '-' }}</span>
                        <span>UAS {{ $g->final_score !== null ? number_format((float) $g->final_score, 0) : '-' }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

@if($allReports->isNotEmpty())
    <div class="card card-aplika">
        <div class="card-header"><h2 class="aplika-section-title">Arsip raport</h2></div>
        <div class="aplika-list-divider">
            @foreach($allReports as $rep)
                <div class="aplika-list-row d-flex justify-content-between align-items-center gap-2">
                    <div>
                        <div class="fw-semibold">{{ $rep->academicTerm?->label }}</div>
                        <div class="text-meta tabular-nums">Rata-rata {{ $rep->average_score !== null ? number_format((float) $rep->average_score, 1) : '-' }}</div>
                    </div>
                    <a href="{{ route('student.reports.pdf', $rep) }}" target="_blank" class="btn btn-sm btn-aplika-secondary">PDF</a>
                </div>
            @endforeach
        </div>
    </div>
@endif
@endsection
