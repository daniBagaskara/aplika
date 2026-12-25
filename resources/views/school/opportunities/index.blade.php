@extends('layouts.app')

@section('title', 'Lomba & beasiswa')

@section('content')
<div class="aplika-action-row">
    <nav class="aplika-segmented" aria-label="Filter jenis informasi">
        <a href="{{ route('school.opportunities.index') }}" class="{{ ! $type ? 'active' : '' }}">Semua</a>
        <a href="{{ route('school.opportunities.index', ['type' => 'competition']) }}" class="{{ $type === 'competition' ? 'active' : '' }}">Lomba</a>
        <a href="{{ route('school.opportunities.index', ['type' => 'scholarship']) }}" class="{{ $type === 'scholarship' ? 'active' : '' }}">Beasiswa</a>
    </nav>
    @if(auth()->user()->isSchoolAdmin())
        <a href="{{ route('school.opportunities.create') }}" class="btn btn-aplika-primary"><i class="bi bi-plus-lg me-1"></i>Tambah</a>
    @endif
</div>

<div class="card card-aplika">
    @if($opportunities->isEmpty())
        <div class="card-body text-center py-5 text-meta-sm">Belum ada informasi lomba atau beasiswa.</div>
    @else
        <div class="table-responsive d-none d-md-block">
            <table class="table table-aplika js-datatable">
                <thead>
                <tr>
                    <th>Judul</th>
                    <th>Jenis</th>
                    <th>Sumber</th>
                    <th>Batas daftar</th>
                    <th>Status</th>
                    <th class="text-end no-sort">Aksi</th>
                </tr>
                </thead>
                <tbody>
                @foreach($opportunities as $item)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $item->title }}</div>
                            <div class="text-meta">{{ $item->organizer ?? '-' }} &middot; {{ ucfirst($item->level) }}</div>
                        </td>
                        <td><span class="plan-tag">{{ $item->typeLabel() }}</span></td>
                        <td>
                            @if($item->is_global)
                                <span class="status-pill status-active"><span class="status-dot"></span><span>Pusat</span></span>
                            @else
                                <span class="plan-tag">Sekolah</span>
                            @endif
                        </td>
                        <td class="tabular-nums">{{ $item->deadline_date?->format('d M Y') ?? '-' }}</td>
                        <td><span class="status-pill {{ $item->statusBadgeClass() }}"><span class="status-dot"></span><span>{{ $item->statusLabel() }}</span></span></td>
                        <td class="text-end text-nowrap">
                            @if($item->registration_url)
                                <a href="{{ $item->registration_url }}" target="_blank" class="btn-ghost">Tautan</a>
                            @endif
                            @if(! $item->is_global && auth()->user()->isSchoolAdmin())
                                <a href="{{ route('school.opportunities.edit', $item) }}" class="btn-ghost">Ubah</a>
                                <form method="POST" action="{{ route('school.opportunities.destroy', $item) }}" class="d-inline" onsubmit="return confirm('Hapus info?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-ghost text-danger">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="aplika-list-divider d-md-none">
            @foreach($opportunities as $item)
                <div class="aplika-list-row">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div class="min-w-0">
                            <div class="fw-semibold text-truncate">{{ $item->title }}</div>
                            <div class="text-meta">{{ $item->organizer ?? '-' }} &middot; {{ ucfirst($item->level) }}</div>
                        </div>
                        <span class="status-pill {{ $item->statusBadgeClass() }}"><span class="status-dot"></span><span>{{ $item->statusLabel() }}</span></span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-meta-sm tabular-nums">{{ $item->typeLabel() }} &middot; {{ $item->deadline_date?->format('d M Y') ?? '-' }}</span>
                        <div class="aplika-mobile-actions">
                            @if($item->registration_url)
                                <a href="{{ $item->registration_url }}" target="_blank" class="btn-ghost">Tautan</a>
                            @endif
                            @if(! $item->is_global && auth()->user()->isSchoolAdmin())
                                <a href="{{ route('school.opportunities.edit', $item) }}" class="btn-ghost">Ubah</a>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
