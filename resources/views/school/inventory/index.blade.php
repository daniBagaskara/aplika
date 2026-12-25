@extends('layouts.app')

@section('title', 'Inventaris & aset')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Daftar barang, lokasi, kondisi, dan penanggung jawab.</div>
    @if(auth()->user()->isSchoolAdmin())
        <a href="{{ route('school.inventory.create') }}" class="btn btn-aplika-primary">
            <i class="bi bi-plus-lg me-1"></i> Tambah aset
        </a>
    @endif
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-sm-4">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-box-seam"></i><span>Total jenis aset</span></div>
                <div class="kpi-value">{{ number_format($summary['total_items']) }}</div>
                <div class="kpi-meta tabular-nums">{{ number_format($summary['total_units']) }} unit tercatat</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-4">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-check2-circle"></i><span>Kondisi baik</span></div>
                <div class="kpi-value">{{ number_format($summary['good']) }}</div>
                <div class="kpi-meta">Siap digunakan</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-4">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-tools"></i><span>Perlu perbaikan</span></div>
                <div class="kpi-value text-aplika-warning">{{ number_format($summary['damaged']) }}</div>
                <div class="kpi-meta">Rusak ringan / berat</div>
            </div>
        </div>
    </div>
</div>

<div class="card card-aplika mb-3">
    <div class="card-body card-body-compact">
        <form method="GET" action="{{ route('school.inventory.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Kondisi barang</label>
                <select name="condition" class="form-select form-select-sm">
                    <option value="">Semua kondisi</option>
                    @foreach($conditions as $key => $label)
                        <option value="{{ $key }}" @selected(request('condition') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-aplika-primary">Terapkan</button>
                <a href="{{ route('school.inventory.index') }}" class="btn btn-sm btn-aplika-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card card-aplika">
    @if($assets->isEmpty())
        <div class="card-body text-center py-5">
            <div class="text-meta-sm mb-3">Belum ada aset inventaris terdaftar.</div>
            @if(auth()->user()->isSchoolAdmin())
                <a href="{{ route('school.inventory.create') }}" class="btn btn-aplika-primary">Tambah aset</a>
            @endif
        </div>
    @else
        <div class="table-responsive d-none d-md-block">
            <table class="table table-aplika js-datatable">
                <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama barang</th>
                    <th>Lokasi</th>
                    <th>Jumlah</th>
                    <th>Penanggung jawab</th>
                    <th>Kondisi</th>
                    @if(auth()->user()->isSchoolAdmin() || $canLogs)
                        <th class="text-end no-sort">Aksi</th>
                    @endif
                </tr>
                </thead>
                <tbody>
                @foreach($assets as $asset)
                    <tr>
                        <td class="fw-semibold tabular-nums text-nowrap">{{ $asset->asset_code }}</td>
                        <td>
                            <div class="fw-semibold">{{ $asset->name }}</div>
                            @if($asset->category)
                                <div class="text-meta">{{ $asset->category }}</div>
                            @endif
                        </td>
                        <td>{{ $asset->location }}</td>
                        <td class="tabular-nums">{{ $asset->quantity }} unit</td>
                        <td>{{ $asset->person_in_charge ?? '-' }}</td>
                        <td class="text-nowrap">
                            <span class="status-pill {{ $asset->conditionBadgeClass() }}">
                                <span class="status-dot"></span>
                                <span>{{ $asset->conditionLabel() }}</span>
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            @if($canLogs)
                                <a href="{{ route('school.inventory.show', $asset) }}" class="btn-ghost">Riwayat</a>
                            @endif
                            @if(auth()->user()->isSchoolAdmin())
                                <a href="{{ route('school.inventory.edit', $asset) }}" class="btn-ghost">Ubah</a>
                                <form method="POST" action="{{ route('school.inventory.destroy', $asset) }}" class="d-inline" onsubmit="return confirm('Hapus aset {{ $asset->name }}?');">
                                    @csrf
                                    @method('DELETE')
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
            @foreach($assets as $asset)
                <div class="aplika-list-row">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <div class="min-w-0">
                            <div class="fw-semibold text-truncate">{{ $asset->name }}</div>
                            <div class="text-meta tabular-nums">{{ $asset->asset_code }} &middot; {{ $asset->location }}</div>
                        </div>
                        <span class="status-pill {{ $asset->conditionBadgeClass() }}">
                            <span class="status-dot"></span>
                            <span>{{ $asset->conditionLabel() }}</span>
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-1">
                        <span class="text-meta-sm tabular-nums">{{ $asset->quantity }} unit &middot; {{ $asset->person_in_charge ?? '-' }}</span>
                        <div class="aplika-mobile-actions">
                            @if($canLogs)
                                <a href="{{ route('school.inventory.show', $asset) }}" class="btn-ghost">Riwayat</a>
                            @endif
                            @if(auth()->user()->isSchoolAdmin())
                                <a href="{{ route('school.inventory.edit', $asset) }}" class="btn-ghost">Ubah</a>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
