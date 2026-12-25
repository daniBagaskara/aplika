@extends('layouts.app')

@section('title', $asset->name)

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle tabular-nums">
        {{ $asset->asset_code }} &middot; {{ $asset->location }}
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('school.inventory.index') }}" class="btn btn-aplika-secondary">Kembali</a>
        @if(auth()->user()->isSchoolAdmin())
            <a href="{{ route('school.inventory.edit', $asset) }}" class="btn btn-aplika-primary">Ubah aset</a>
        @endif
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card card-aplika mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="aplika-section-title">Informasi aset</h2>
                <span class="status-pill {{ $asset->conditionBadgeClass() }}">
                    <span class="status-dot"></span>
                    <span>{{ $asset->conditionLabel() }}</span>
                </span>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="text-meta mb-1">Kode &amp; nama</div>
                        <div class="fw-semibold">{{ $asset->asset_code }} &mdash; {{ $asset->name }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-meta mb-1">Lokasi</div>
                        <div class="fw-semibold">{{ $asset->location }}</div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="text-meta mb-1">Jumlah</div>
                        <div class="fw-medium tabular-nums">{{ $asset->quantity }} unit</div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="text-meta mb-1">Penanggung jawab</div>
                        <div class="fw-medium">{{ $asset->person_in_charge ?? '-' }}</div>
                    </div>
                    @if($asset->unit)
                        <div class="col-md-4">
                            <div class="text-meta mb-1">Unit yayasan</div>
                            <div class="fw-medium">{{ $asset->unit->name }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="card card-aplika">
            <div class="card-header"><h2 class="aplika-section-title">Riwayat perawatan &amp; mutasi</h2></div>
            @if($asset->logs->isEmpty())
                <div class="card-body text-meta-sm">Belum ada catatan perawatan atau mutasi.</div>
            @else
                <div class="aplika-list-divider">
                    @foreach($asset->logs as $log)
                        <div class="aplika-list-row">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                <span class="plan-tag">{{ $log->typeLabel() }}</span>
                                <span class="text-meta tabular-nums">{{ $log->log_date->format('d M Y') }}</span>
                            </div>
                            @if($log->log_type === \App\Models\AssetLog::TYPE_MUTATION)
                                <div class="fw-medium">
                                    Dipindahkan dari <strong>{{ $log->from_location ?? '-' }}</strong> ke <strong>{{ $log->to_location }}</strong>
                                </div>
                            @else
                                <div class="fw-medium tabular-nums">
                                    Biaya: Rp {{ number_format((float) $log->cost, 0, ',', '.') }}
                                </div>
                            @endif
                            @if($log->notes || $log->performed_by)
                                <div class="text-meta-sm mt-1">
                                    {{ $log->performed_by ? 'Pelaksana: '.$log->performed_by.' · ' : '' }}{{ $log->notes }}
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card card-aplika">
            <div class="card-header"><h2 class="aplika-section-title">Catat perawatan / mutasi</h2></div>
            <div class="card-body p-4">
                @if(! $school->hasFeature('inventory_maintenance_stock'))
                    <div class="text-meta-sm">Tersedia khusus pada paket Premium.</div>
                @elseif(auth()->user()->isSchoolAdmin())
                    <form method="POST" action="{{ route('school.inventory.logs.store', $asset) }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Jenis <span class="text-danger">*</span></label>
                            <select name="log_type" id="log_type" class="form-select" required>
                                <option value="maintenance">Perawatan / perbaikan</option>
                                <option value="mutation">Mutasi lokasi</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tanggal <span class="text-danger">*</span></label>
                            <input type="date" name="log_date" value="{{ now()->toDateString() }}" class="form-control tabular-nums" required>
                        </div>
                        <div class="mb-3 d-none" id="to_location_wrap">
                            <label class="form-label">Lokasi tujuan <span class="text-danger">*</span></label>
                            <input type="text" name="to_location" class="form-control" placeholder="Ruang Lab Komputer">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Biaya (Rp)</label>
                            <input type="number" step="0.01" min="0" name="cost" value="0" class="form-control tabular-nums">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Pelaksana</label>
                            <input type="text" name="performed_by" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Keterangan</label>
                            <textarea name="notes" rows="2" class="form-control"></textarea>
                        </div>
                        <button type="submit" class="btn btn-aplika-primary w-100">Simpan riwayat</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const typeSelect = document.getElementById('log_type');
    const locWrap = document.getElementById('to_location_wrap');
    if (typeSelect && locWrap) {
        typeSelect.addEventListener('change', function () {
            locWrap.classList.toggle('d-none', typeSelect.value !== 'mutation');
        });
    }
});
</script>
@endpush
