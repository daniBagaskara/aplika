@extends('layouts.app')

@section('title', 'Lomba & Beasiswa')

@section('content')
<div class="aplika-action-row">
    <span class="aplika-page-subtitle">Tampil otomatis di semua sekolah dan portal siswa.</span>
    <a href="{{ route('super-admin.opportunities.create') }}" class="btn btn-aplika-primary">
        <i class="bi bi-plus-lg me-1"></i> Tambah info
    </a>
</div>

<div class="card card-aplika">
    @if($opportunities->isEmpty())
        <div class="card-body text-center py-5">
            <div class="text-meta-sm mb-3">Belum ada info lomba atau beasiswa pusat.</div>
            <a href="{{ route('super-admin.opportunities.create') }}" class="btn btn-aplika-primary">Tambah info</a>
        </div>
    @else
        <div class="table-responsive d-none d-md-block">
            <table class="table table-aplika">
                <thead>
                <tr>
                    <th>Judul</th>
                    <th>Jenis</th>
                    <th>Tingkat</th>
                    <th>Batas daftar</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
                </thead>
                <tbody>
                @foreach($opportunities as $item)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $item->title }}</div>
                            <div class="text-meta">{{ $item->organizer ?? '-' }}</div>
                        </td>
                        <td><span class="plan-tag">{{ $item->typeLabel() }}</span></td>
                        <td class="text-capitalize">{{ $item->level }}</td>
                        <td class="tabular-nums text-nowrap">{{ $item->deadline_date?->format('d M Y') ?? '-' }}</td>
                        <td>
                            <span class="status-pill {{ $item->statusBadgeClass() }}">
                                <span class="status-dot"></span>
                                <span>{{ $item->statusLabel() }}</span>
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('super-admin.opportunities.edit', $item) }}" class="btn-ghost">Ubah</a>
                            <form method="POST" action="{{ route('super-admin.opportunities.destroy', $item) }}" class="d-inline" onsubmit="return confirm('Hapus info ini?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-ghost text-danger">Hapus</button>
                            </form>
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
                        <span class="status-pill {{ $item->statusBadgeClass() }}">
                            <span class="status-dot"></span>
                            <span>{{ $item->statusLabel() }}</span>
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center gap-2 text-meta tabular-nums">
                            <span class="plan-tag">{{ $item->typeLabel() }}</span>
                            <span>{{ $item->deadline_date?->format('d M Y') ?? '-' }}</span>
                        </div>
                        <div class="aplika-mobile-actions">
                            <a href="{{ route('super-admin.opportunities.edit', $item) }}" class="btn-ghost">Ubah</a>
                            <form method="POST" action="{{ route('super-admin.opportunities.destroy', $item) }}" class="d-inline" onsubmit="return confirm('Hapus info ini?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-ghost text-danger">Hapus</button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
