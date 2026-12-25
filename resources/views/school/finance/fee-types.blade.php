@extends('layouts.app')

@section('title', 'Jenis tagihan')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Komponen biaya SPP, kegiatan, dan tagihan tahunan.</div>
    <div class="d-flex gap-2">
        <a href="{{ route('school.finance.index') }}" class="btn btn-aplika-secondary">Kembali</a>
        <a href="{{ route('school.finance.fee-types.create') }}" class="btn btn-aplika-primary">
            <i class="bi bi-plus-lg me-1"></i> Tambah jenis
        </a>
    </div>
</div>

<div class="card card-aplika">
    @if($feeTypes->isEmpty())
        <div class="card-body text-center py-5">
            <div class="text-meta-sm mb-3">Belum ada jenis tagihan dibuat.</div>
            <a href="{{ route('school.finance.fee-types.create') }}" class="btn btn-aplika-primary">Tambah jenis</a>
        </div>
    @else
        <div class="table-responsive d-none d-md-block">
            <table class="table table-aplika">
                <thead>
                <tr>
                    <th>Nama jenis tagihan</th>
                    <th>Kategori</th>
                    <th>Nominal standar</th>
                    <th>Tagihan</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
                </thead>
                <tbody>
                @foreach($feeTypes as $ft)
                    <tr>
                        <td class="fw-semibold">{{ $ft->name }}</td>
                        <td><span class="plan-tag">{{ $ft->categoryLabel() }}</span></td>
                        <td class="tabular-nums">Rp {{ number_format((float) $ft->default_amount, 0, ',', '.') }}</td>
                        <td class="tabular-nums">{{ $ft->bills_count }}</td>
                        <td>
                            <span class="status-pill {{ $ft->is_active ? 'status-active' : 'status-neutral' }}">
                                <span class="status-dot"></span>
                                <span>{{ $ft->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('school.finance.fee-types.edit', $ft) }}" class="btn-ghost">Ubah</a>
                            <form method="POST" action="{{ route('school.finance.fee-types.destroy', $ft) }}" class="d-inline" onsubmit="return confirm('Hapus jenis tagihan {{ $ft->name }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-ghost text-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="aplika-list-divider d-md-none">
            @foreach($feeTypes as $ft)
                <div class="aplika-list-row">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <div>
                            <div class="fw-semibold">{{ $ft->name }}</div>
                            <div class="text-meta tabular-nums">Rp {{ number_format((float) $ft->default_amount, 0, ',', '.') }} &middot; {{ $ft->bills_count }} tagihan</div>
                        </div>
                        <span class="status-pill {{ $ft->is_active ? 'status-active' : 'status-neutral' }}">
                            <span class="status-dot"></span>
                            <span>{{ $ft->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-1">
                        <span class="plan-tag">{{ $ft->categoryLabel() }}</span>
                        <div class="aplika-mobile-actions">
                            <a href="{{ route('school.finance.fee-types.edit', $ft) }}" class="btn-ghost">Ubah</a>
                            <form method="POST" action="{{ route('school.finance.fee-types.destroy', $ft) }}" onsubmit="return confirm('Hapus jenis tagihan {{ $ft->name }}?');">
                                @csrf
                                @method('DELETE')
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
