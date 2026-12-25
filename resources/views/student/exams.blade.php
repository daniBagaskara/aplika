@extends('layouts.student')

@section('title', 'Ujian & kartu ujian')

@section('content')
@forelse($events as $event)
    @php
        $card = $cardsByEvent->get($event->id);
        $blockedByBills = $event->require_paid_bills && $hasUnpaidBills;
        $schedules = $schedulesByEvent->get($event->id, collect());
    @endphp
    <div class="card card-aplika mb-3">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <div class="fw-semibold">{{ $event->title }}</div>
                <div class="text-meta fw-normal tabular-nums">{{ $event->typeLabel() }} &middot; {{ $event->start_date->format('d M') }} &ndash; {{ $event->end_date->format('d M Y') }}</div>
            </div>
            <div>
                @if(! $card)
                    <span class="status-pill status-neutral"><span class="status-dot"></span><span>Kartu belum terbit</span></span>
                @elseif($blockedByBills)
                    <span class="status-pill status-danger"><span class="status-dot"></span><span>Terkunci karena tunggakan</span></span>
                @else
                    <a href="{{ route('student.exam-cards.pdf', $card) }}" target="_blank" class="btn btn-sm btn-aplika-primary">
                        <i class="bi bi-download me-1"></i>Unduh kartu PDF
                    </a>
                @endif
            </div>
        </div>
        @if($card)
            <div class="card-body py-2 px-3 border-bottom info-callout-neutral rounded-0 text-meta-sm tabular-nums">
                No. peserta <strong class="text-dark">{{ $card->participant_number }}</strong>
                &middot; Ruang <strong class="text-dark">{{ $card->room ?? '-' }}</strong>
                &middot; Kursi <strong class="text-dark">{{ $card->seat_number ?? '-' }}</strong>
            </div>
        @endif
        @if($schedules->isNotEmpty())
            <div class="table-responsive d-none d-md-block">
                <table class="table table-aplika">
                    <thead><tr><th>Tanggal</th><th>Jam</th><th>Mata pelajaran</th><th>Ruang</th></tr></thead>
                    <tbody>
                    @foreach($schedules as $sch)
                        <tr>
                            <td class="tabular-nums">{{ $sch->exam_date->format('d M Y') }}</td>
                            <td class="tabular-nums">{{ $sch->start_time }} &ndash; {{ $sch->end_time }}</td>
                            <td class="fw-medium">{{ $sch->subject?->name }}</td>
                            <td>{{ $sch->room ?? '-' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <div class="aplika-list-divider d-md-none">
                @foreach($schedules as $sch)
                    <div class="aplika-list-row d-flex justify-content-between align-items-center gap-2">
                        <div>
                            <div class="fw-semibold">{{ $sch->subject?->name }}</div>
                            <div class="text-meta tabular-nums">{{ $sch->exam_date->format('d M Y') }} &middot; {{ $sch->start_time }} &ndash; {{ $sch->end_time }}</div>
                        </div>
                        @if($sch->room)
                            <span class="plan-tag flex-shrink-0">{{ $sch->room }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@empty
    <div class="card card-aplika">
        <div class="card-body text-center py-5 text-meta-sm">Belum ada jadwal ujian diterbitkan.</div>
    </div>
@endforelse
@endsection
