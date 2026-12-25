@extends('layouts.student')

@section('title', 'Jadwal')

@section('content')
<div class="aplika-action-row">
    <span class="plan-tag">{{ $student->academicClass?->name ?? 'Belum ada kelas' }}</span>
    <form method="GET" action="{{ route('student.schedules') }}" class="d-flex gap-2">
        <select name="term_id" class="form-select form-select-sm filter-select-auto" onchange="this.form.submit()">
            @foreach($terms as $t)
                <option value="{{ $t->id }}" @selected($selectedTermId === $t->id)>{{ $t->label }}</option>
            @endforeach
        </select>
    </form>
</div>

<div class="row g-3">
    @foreach($days as $num => $lbl)
        <div class="col-md-6 col-xl-4">
            <div class="schedule-day-card">
                <div class="schedule-day-header">{{ $lbl }}</div>
                @forelse($schedulesByDay->get($num, collect()) as $slot)
                    <div class="schedule-slot">
                        <div class="schedule-time">{{ $slot->start_time }} &ndash; {{ $slot->end_time }}</div>
                        <div class="fw-semibold">{{ $slot->subject?->name }}</div>
                        <div class="text-meta">{{ $slot->teacher?->full_name ?? '-' }}{{ $slot->room ? ' · '.$slot->room : '' }}</div>
                    </div>
                @empty
                    <div class="schedule-slot text-meta">Kosong</div>
                @endforelse
            </div>
        </div>
    @endforeach
</div>
@endsection
