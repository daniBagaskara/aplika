@extends('layouts.student')

@section('title', 'Lomba & beasiswa')

@section('content')
<div class="mb-3">
    <nav class="aplika-segmented" aria-label="Filter informasi">
        <a href="{{ route('student.opportunities', ['tab' => 'all']) }}" class="{{ $tab === 'all' ? 'active' : '' }}">Semua</a>
        <a href="{{ route('student.opportunities', ['tab' => 'competition']) }}" class="{{ $tab === 'competition' ? 'active' : '' }}">Lomba</a>
        <a href="{{ route('student.opportunities', ['tab' => 'scholarship']) }}" class="{{ $tab === 'scholarship' ? 'active' : '' }}">Beasiswa</a>
        <a href="{{ route('student.opportunities', ['tab' => 'saved']) }}" class="{{ $tab === 'saved' ? 'active' : '' }}">Disimpan</a>
    </nav>
</div>

<div class="row g-3">
    @forelse($opportunities as $item)
        @php $saved = in_array($item->id, $bookmarkedIds, true); @endphp
        <div class="col-md-6 col-xl-4">
            <div class="opportunity-card">
                @if($item->posterUrl())
                    <img src="{{ $item->posterUrl() }}" alt="{{ $item->title }}" class="opportunity-poster">
                @else
                    <div class="opportunity-poster-placeholder {{ $item->type === 'competition' ? 'is-competition' : '' }}">
                        <i class="bi {{ $item->type === 'scholarship' ? 'bi-award' : 'bi-trophy' }}"></i>
                    </div>
                @endif
                <div class="p-3 d-flex flex-column flex-grow-1">
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                        <span class="plan-tag">{{ $item->typeLabel() }} &middot; {{ ucfirst($item->level) }}</span>
                        @if($item->is_global)
                            <span class="status-pill status-active"><span class="status-dot"></span><span>Pusat</span></span>
                        @endif
                    </div>
                    <h2 class="aplika-section-title mb-1">{{ $item->title }}</h2>
                    <div class="text-meta mb-2">
                        {{ $item->organizer ?? '-' }}{{ $item->target_levels ? ' · '.$item->target_levels : '' }}
                    </div>
                    @if($item->summary)
                        <p class="text-meta-sm mb-3">{{ \Illuminate\Support\Str::limit($item->summary, 110) }}</p>
                    @endif
                    <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center gap-2">
                        <span class="text-meta tabular-nums">
                            {{ $item->deadline_date ? 's/d '.$item->deadline_date->format('d M Y') : 'Terbuka' }}
                        </span>
                        <div class="d-flex gap-1">
                            <form method="POST" action="{{ route('student.opportunities.bookmark', $item) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-aplika-secondary" title="Simpan" aria-label="Simpan">
                                    <i class="bi {{ $saved ? 'bi-bookmark-fill text-aplika-primary' : 'bi-bookmark' }}"></i>
                                </button>
                            </form>
                            @if($item->registration_url)
                                <a href="{{ $item->registration_url }}" target="_blank" class="btn btn-sm btn-aplika-primary">Daftar</a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="card card-aplika">
                <div class="card-body text-center py-5 text-meta-sm">Belum ada info tersedia.</div>
            </div>
        </div>
    @endforelse
</div>
@endsection
