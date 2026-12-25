@extends('layouts.app')

@section('title', 'Gelombang PPDB')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Gelombang, jalur pendaftaran, dan statistik kuota.</div>
    <div class="d-flex gap-2">
        <a href="{{ route('school.ppdb.index') }}" class="btn btn-aplika-secondary">Kembali</a>
        @if(auth()->user()->isSchoolAdmin())
            <a href="{{ route('school.ppdb.waves.create') }}" class="btn btn-aplika-primary">
                <i class="bi bi-plus-lg me-1"></i> Tambah gelombang
            </a>
        @endif
    </div>
</div>

@if($waves->isNotEmpty())
<div class="card card-aplika mb-4">
    <div class="card-header"><h2 class="aplika-section-title">Statistik per gelombang</h2></div>
    <div class="card-body">
        <div class="chart-wrap-sm">
            <canvas id="ppdbWavesChart"></canvas>
        </div>
    </div>
</div>
@endif

<div class="card card-aplika">
    @if($waves->isEmpty())
        <div class="card-body text-center py-5">
            <div class="text-meta-sm mb-3">Belum ada gelombang PPDB dibuat.</div>
            @if(auth()->user()->isSchoolAdmin())
                <a href="{{ route('school.ppdb.waves.create') }}" class="btn btn-aplika-primary">Tambah gelombang</a>
            @endif
        </div>
    @else
        <div class="table-responsive d-none d-md-block">
            <table class="table table-aplika">
                <thead>
                <tr>
                    <th>Gelombang</th>
                    <th>Jalur</th>
                    <th>Jadwal</th>
                    <th>Pendaftar / kuota</th>
                    <th>Diterima</th>
                    <th>Status</th>
                    @if(auth()->user()->isSchoolAdmin())
                        <th class="text-end">Aksi</th>
                    @endif
                </tr>
                </thead>
                <tbody>
                @foreach($waves as $wave)
                    <tr>
                        <td class="fw-semibold">{{ $wave->name }}</td>
                        <td><span class="plan-tag">{{ $wave->track }}</span></td>
                        <td class="tabular-nums text-meta-sm">
                            {{ $wave->start_date?->format('d M Y') ?? '-' }} &ndash; {{ $wave->end_date?->format('d M Y') ?? '-' }}
                        </td>
                        <td class="tabular-nums fw-medium">{{ $wave->applicants_count }} / {{ $wave->quota }}</td>
                        <td class="tabular-nums">{{ $wave->accepted_count }}</td>
                        <td>
                            <span class="status-pill {{ $wave->is_active ? 'status-active' : 'status-neutral' }}">
                                <span class="status-dot"></span>
                                <span>{{ $wave->is_active ? 'Dibuka' : 'Ditutup' }}</span>
                            </span>
                        </td>
                        @if(auth()->user()->isSchoolAdmin())
                            <td class="text-end text-nowrap">
                                <a href="{{ route('school.ppdb.waves.edit', $wave) }}" class="btn-ghost">Ubah</a>
                                <form method="POST" action="{{ route('school.ppdb.waves.destroy', $wave) }}" class="d-inline" onsubmit="return confirm('Hapus gelombang {{ $wave->name }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-ghost text-danger">Hapus</button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="aplika-list-divider d-md-none">
            @foreach($waves as $wave)
                <div class="aplika-list-row">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <div>
                            <div class="fw-semibold">{{ $wave->name }}</div>
                            <div class="text-meta tabular-nums">{{ $wave->track }} &middot; {{ $wave->applicants_count }}/{{ $wave->quota }} pendaftar</div>
                        </div>
                        <span class="status-pill {{ $wave->is_active ? 'status-active' : 'status-neutral' }}">
                            <span class="status-dot"></span>
                            <span>{{ $wave->is_active ? 'Dibuka' : 'Ditutup' }}</span>
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-1">
                        <span class="text-meta tabular-nums">Diterima {{ $wave->accepted_count }}</span>
                        @if(auth()->user()->isSchoolAdmin())
                            <div class="aplika-mobile-actions">
                                <a href="{{ route('school.ppdb.waves.edit', $wave) }}" class="btn-ghost">Ubah</a>
                                <form method="POST" action="{{ route('school.ppdb.waves.destroy', $wave) }}" onsubmit="return confirm('Hapus gelombang {{ $wave->name }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-ghost text-danger">Hapus</button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection

@push('scripts')
@if($waves->isNotEmpty())
<script src="{{ asset('assets/vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('ppdbWavesChart');
    if (!canvas || typeof Chart === 'undefined') return;

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: @json($chartLabels),
            datasets: [
                {
                    label: 'Pendaftar',
                    data: @json($chartTotal),
                    backgroundColor: window.aplikaToken('--aplika-primary', '#1D4ED8'),
                    borderRadius: 6
                },
                {
                    label: 'Diterima',
                    data: @json($chartAccepted),
                    backgroundColor: window.aplikaToken('--aplika-accent-bar', '#0D9488'),
                    borderRadius: 6
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true, grid: { color: window.aplikaToken('--aplika-border', '#E2E8F0') } },
                x: { grid: { display: false } }
            }
        }
    });
});
</script>
@endif
@endpush
