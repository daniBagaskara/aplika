@extends('layouts.app')

@section('title', 'Kas vs bank')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Penerimaan tunai, transfer, QRIS, dan potongan beasiswa.</div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('school.finance.index') }}" class="btn btn-aplika-secondary">Kembali</a>
        <a href="{{ route('school.finance.report.export', ['date_from' => $dateFrom, 'date_to' => $dateTo, 'format' => 'xlsx']) }}" class="btn btn-aplika-secondary">
            <i class="bi bi-file-earmark-excel me-1"></i> Excel
        </a>
        <a href="{{ route('school.finance.report.export', ['date_from' => $dateFrom, 'date_to' => $dateTo, 'format' => 'csv']) }}" class="btn btn-aplika-secondary">
            <i class="bi bi-filetype-csv me-1"></i> CSV
        </a>
    </div>
</div>

<div class="card card-aplika mb-3">
    <div class="card-body card-body-compact">
        <form method="GET" action="{{ route('school.finance.report') }}" class="row g-2 align-items-end">
            <div class="col-6 col-md-3">
                <label class="form-label">Dari tanggal</label>
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control form-control-sm tabular-nums">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label">Sampai tanggal</label>
                <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control form-control-sm tabular-nums">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-sm btn-aplika-primary w-100">Tampilkan</button>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-cash"></i><span>Kas tunai</span></div>
                <div class="kpi-value kpi-value-currency">Rp {{ number_format($report['cash_total'], 0, ',', '.') }}</div>
                <div class="kpi-meta">Pembayaran tunai</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-bank"></i><span>Bank &amp; QRIS</span></div>
                <div class="kpi-value kpi-value-currency">Rp {{ number_format($report['bank_total'], 0, ',', '.') }}</div>
                <div class="kpi-meta tabular-nums">Transfer Rp {{ number_format($report['transfer_total'], 0, ',', '.') }} &middot; QRIS Rp {{ number_format($report['qris_total'], 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-calculator"></i><span>Total diterima</span></div>
                <div class="kpi-value kpi-value-currency">Rp {{ number_format($report['grand_total'], 0, ',', '.') }}</div>
                <div class="kpi-meta tabular-nums">{{ $report['payments']->count() }} transaksi</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-percent"></i><span>Potongan</span></div>
                <div class="kpi-value kpi-value-currency">Rp {{ number_format($report['discount_total'], 0, ',', '.') }}</div>
                <div class="kpi-meta">Total beasiswa</div>
            </div>
        </div>
    </div>
</div>

<div class="card card-aplika">
    <div class="card-header">
        <h2 class="aplika-section-title tabular-nums">Transaksi ({{ $dateFrom }} &ndash; {{ $dateTo }})</h2>
    </div>
    @if($report['payments']->isEmpty())
        <div class="card-body text-center py-5 text-meta-sm">Belum ada transaksi pada rentang tanggal ini.</div>
    @else
        <div class="table-responsive d-none d-md-block">
            <table class="table table-aplika js-datatable">
                <thead>
                <tr>
                    <th>No. kwitansi</th>
                    <th>Tanggal</th>
                    <th>Siswa</th>
                    <th>Jenis &amp; periode</th>
                    <th>Kanal</th>
                    <th class="text-end">Nominal</th>
                </tr>
                </thead>
                <tbody>
                @foreach($report['payments'] as $pay)
                    <tr>
                        <td class="tabular-nums fw-semibold">{{ $pay->receipt_number }}</td>
                        <td class="tabular-nums">{{ $pay->payment_date->format('d M Y') }}</td>
                        <td>{{ $pay->bill?->student?->full_name ?? '-' }}</td>
                        <td>{{ $pay->bill?->feeType?->name ?? '-' }} ({{ $pay->bill?->period_label }})</td>
                        <td><span class="plan-tag">{{ $pay->methodLabel() }}</span></td>
                        <td class="text-end fw-semibold tabular-nums">Rp {{ number_format((float) $pay->amount, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="aplika-list-divider d-md-none">
            @foreach($report['payments'] as $pay)
                <div class="aplika-list-row">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <div class="min-w-0">
                            <div class="fw-semibold text-truncate">{{ $pay->bill?->student?->full_name ?? '-' }}</div>
                            <div class="text-meta tabular-nums">{{ $pay->receipt_number }} &middot; {{ $pay->payment_date->format('d M Y') }}</div>
                        </div>
                        <span class="plan-tag">{{ $pay->methodLabel() }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-1">
                        <span class="text-meta-sm">{{ $pay->bill?->feeType?->name ?? '-' }}</span>
                        <span class="fw-semibold tabular-nums">Rp {{ number_format((float) $pay->amount, 0, ',', '.') }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
