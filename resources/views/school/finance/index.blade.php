@extends('layouts.app')

@section('title', 'Keuangan & SPP')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Ringkasan pemasukan, tagihan rutin, dan tunggakan siswa.</div>
    <div class="d-flex flex-wrap gap-2">
        @if($school->hasFeature('finance_scholarship_advanced'))
            <a href="{{ route('school.finance.report') }}" class="btn btn-aplika-secondary">
                <i class="bi bi-bank me-1"></i> Kas &amp; bank
            </a>
        @endif
        <a href="{{ route('school.finance.arrears') }}" class="btn btn-aplika-secondary">
            <i class="bi bi-exclamation-circle me-1"></i> Tunggakan
        </a>
        @if(auth()->user()->hasRole('school_admin', 'treasurer'))
            <a href="{{ route('school.finance.fee-types.index') }}" class="btn btn-aplika-secondary">
                <i class="bi bi-tags me-1"></i> Jenis tagihan
            </a>
            <a href="{{ route('school.finance.bills.create') }}" class="btn btn-aplika-primary">
                <i class="bi bi-plus-lg me-1"></i> Terbitkan tagihan
            </a>
        @endif
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-wallet2"></i><span>Pemasukan bulan ini</span></div>
                <div class="kpi-value kpi-value-currency">Rp {{ number_format($thisMonthIncome, 0, ',', '.') }}</div>
                <div class="kpi-meta">{{ now()->translatedFormat('F Y') }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-check2-circle"></i><span>Total terbayar</span></div>
                <div class="kpi-value kpi-value-currency">Rp {{ number_format($totalPaid, 0, ',', '.') }}</div>
                <div class="kpi-meta">Pembayaran masuk</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-exclamation-triangle"></i><span>Total tunggakan</span></div>
                <div class="kpi-value kpi-value-currency text-aplika-danger">Rp {{ number_format($totalArrears, 0, ',', '.') }}</div>
                <div class="kpi-meta">
                    <a href="{{ route('school.finance.arrears') }}" class="text-decoration-none fw-medium text-aplika-primary">Lihat rincian</a>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-receipt"></i><span>Total ditagihkan</span></div>
                <div class="kpi-value kpi-value-currency">Rp {{ number_format($totalBilled, 0, ',', '.') }}</div>
                <div class="kpi-meta tabular-nums">{{ $bills->count() }} tagihan</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card card-aplika h-100">
            <div class="card-header"><h2 class="aplika-section-title">Tren pemasukan 6 bulan</h2></div>
            <div class="card-body">
                <div class="chart-wrap-sm">
                    <canvas id="sppIncomeChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card card-aplika h-100">
            <div class="card-header"><h2 class="aplika-section-title">Saring tagihan</h2></div>
            <div class="card-body">
                <form method="GET" action="{{ route('school.finance.index') }}" class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Status pembayaran</label>
                        <select name="status" class="form-select">
                            <option value="">Semua status</option>
                            <option value="unpaid" @selected(request('status') === 'unpaid')>Belum lunas</option>
                            <option value="partial" @selected(request('status') === 'partial')>Sebagian</option>
                            <option value="paid" @selected(request('status') === 'paid')>Lunas</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label">Bulan</label>
                        <select name="period_month" class="form-select">
                            <option value="">Semua</option>
                            @for($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}" @selected((string) request('period_month') === (string) $m)>{{ $m }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label">Tahun</label>
                        <input type="number" name="period_year" value="{{ request('period_year') }}" class="form-control tabular-nums" placeholder="{{ now()->year }}">
                    </div>
                    <div class="col-12 d-flex gap-2">
                        <button type="submit" class="btn btn-aplika-primary w-100">Terapkan</button>
                        <a href="{{ route('school.finance.index') }}" class="btn btn-aplika-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card card-aplika">
    <div class="card-header"><h2 class="aplika-section-title">Daftar tagihan siswa</h2></div>

    @if($bills->isEmpty())
        <div class="card-body text-center py-5">
            <div class="text-meta-sm mb-3">Belum ada tagihan siswa untuk filter ini.</div>
            @if(auth()->user()->hasRole('school_admin', 'treasurer'))
                <a href="{{ route('school.finance.bills.create') }}" class="btn btn-aplika-primary">Terbitkan tagihan</a>
            @endif
        </div>
    @else
        <div class="table-responsive d-none d-md-block">
            <table class="table table-aplika js-datatable">
                <thead>
                <tr>
                    <th>No. tagihan</th>
                    <th>Siswa</th>
                    <th>Jenis &amp; periode</th>
                    <th>Nominal</th>
                    <th>Terbayar</th>
                    <th>Status</th>
                    <th class="text-end no-sort">Aksi</th>
                </tr>
                </thead>
                <tbody>
                @foreach($bills as $bill)
                    <tr>
                        <td class="fw-semibold tabular-nums text-nowrap">{{ $bill->bill_number }}</td>
                        <td>
                            <div class="fw-medium">{{ $bill->student?->full_name ?? '-' }}</div>
                            <div class="text-meta tabular-nums">
                                {{ $bill->student?->nis ?? '-' }} &middot; {{ $bill->student?->academicClass?->name ?? 'Tanpa rombel' }}
                            </div>
                        </td>
                        <td>
                            <div>{{ $bill->feeType?->name ?? '-' }}</div>
                            <div class="text-meta tabular-nums">{{ $bill->period_label }}</div>
                        </td>
                        <td class="tabular-nums text-nowrap">Rp {{ number_format($bill->netAmount(), 0, ',', '.') }}</td>
                        <td class="tabular-nums text-nowrap">
                            <div>Rp {{ number_format((float) $bill->paid_amount, 0, ',', '.') }}</div>
                            @if($bill->remainingAmount() > 0)
                                <div class="text-meta text-aplika-danger">Sisa Rp {{ number_format($bill->remainingAmount(), 0, ',', '.') }}</div>
                            @endif
                        </td>
                        <td class="text-nowrap">
                            <span class="status-pill {{ $bill->statusBadgeClass() }}">
                                <span class="status-dot"></span>
                                <span>{{ $bill->statusLabel() }}</span>
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('school.finance.bills.show', $bill) }}" class="btn-ghost">
                                {{ $bill->remainingAmount() > 0 && auth()->user()->hasRole('school_admin', 'treasurer') ? 'Bayar' : 'Detail' }}
                            </a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="aplika-list-divider d-md-none">
            @foreach($bills as $bill)
                <div class="aplika-list-row">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <div class="min-w-0">
                            <div class="fw-semibold text-truncate">{{ $bill->student?->full_name ?? '-' }}</div>
                            <div class="text-meta tabular-nums">{{ $bill->bill_number }} &middot; {{ $bill->period_label }}</div>
                        </div>
                        <span class="status-pill {{ $bill->statusBadgeClass() }}">
                            <span class="status-dot"></span>
                            <span>{{ $bill->statusLabel() }}</span>
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-1 tabular-nums">
                        <span class="text-meta-sm">Sisa <strong class="text-dark">Rp {{ number_format($bill->remainingAmount(), 0, ',', '.') }}</strong></span>
                        <a href="{{ route('school.finance.bills.show', $bill) }}" class="btn-ghost">
                            {{ $bill->remainingAmount() > 0 && auth()->user()->hasRole('school_admin', 'treasurer') ? 'Bayar' : 'Detail' }}
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('sppIncomeChart');
    if (!canvas || typeof Chart === 'undefined') return;

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: @json($incomeTrend['labels']),
            datasets: [{
                label: 'Pemasukan SPP (Rp)',
                data: @json($incomeTrend['totals']),
                backgroundColor: window.aplikaToken('--aplika-primary', '#1D4ED8'),
                hoverBackgroundColor: window.aplikaToken('--aplika-accent-bar', '#0D9488'),
                borderRadius: 6,
                maxBarThickness: 38
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: window.aplikaToken('--aplika-border', '#E2E8F0') },
                    ticks: {
                        callback: function (value) {
                            return 'Rp ' + Number(value).toLocaleString('id-ID');
                        }
                    }
                },
                x: { grid: { display: false } }
            }
        }
    });
});
</script>
@endpush
