@extends('layouts.app')

@section('title', 'Laporan tunggakan')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle tabular-nums">
        Sisa tunggakan: <strong class="text-aplika-danger">Rp {{ number_format($totalArrears, 0, ',', '.') }}</strong> ({{ $arrears->count() }} tagihan)
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('school.finance.index') }}" class="btn btn-aplika-secondary">Kembali</a>
        <a href="{{ route('school.finance.arrears.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}" class="btn btn-aplika-secondary">
            <i class="bi bi-file-earmark-excel me-1"></i> Excel
        </a>
        <a href="{{ route('school.finance.arrears.export', array_merge(request()->query(), ['format' => 'csv'])) }}" class="btn btn-aplika-secondary">
            <i class="bi bi-filetype-csv me-1"></i> CSV
        </a>
    </div>
</div>

<div class="card card-aplika mb-3">
    <div class="card-body card-body-compact">
        <form method="GET" action="{{ route('school.finance.arrears') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Rombel</label>
                <select name="class_id" class="form-select form-select-sm js-select2" data-placeholder="Semua rombel..." data-allow-clear="true">
                    <option value=""></option>
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}" @selected((string) request('class_id') === (string) $cls->id)>{{ $cls->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">Bulan</label>
                <input type="number" min="1" max="12" name="period_month" value="{{ request('period_month') }}" class="form-control form-control-sm tabular-nums" placeholder="1-12">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">Tahun</label>
                <input type="number" name="period_year" value="{{ request('period_year') }}" class="form-control form-control-sm tabular-nums" placeholder="{{ now()->year }}">
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-aplika-primary w-100">Terapkan</button>
                <a href="{{ route('school.finance.arrears') }}" class="btn btn-sm btn-aplika-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card card-aplika">
    @if($arrears->isEmpty())
        <div class="card-body text-center py-5 text-meta-sm">Tidak ada tunggakan untuk filter ini.</div>
    @else
        <div class="table-responsive d-none d-md-block">
            <table class="table table-aplika js-datatable">
                <thead>
                <tr>
                    <th>No. tagihan</th>
                    <th>Siswa</th>
                    <th>Rombel</th>
                    <th>Jenis &amp; periode</th>
                    <th>Sisa</th>
                    <th>Status</th>
                    <th class="text-end no-sort">Aksi</th>
                </tr>
                </thead>
                <tbody>
                @foreach($arrears as $bill)
                    <tr>
                        <td class="tabular-nums fw-medium">{{ $bill->bill_number }}</td>
                        <td>
                            <div class="fw-semibold">{{ $bill->student?->full_name }}</div>
                            <div class="text-meta tabular-nums">{{ $bill->student?->parent_phone ?? '-' }}</div>
                        </td>
                        <td>{{ $bill->student?->academicClass?->name ?? '-' }}</td>
                        <td>{{ $bill->feeType?->name }} ({{ $bill->period_label }})</td>
                        <td class="fw-semibold text-aplika-danger tabular-nums">Rp {{ number_format($bill->remainingAmount(), 0, ',', '.') }}</td>
                        <td>
                            <span class="status-pill {{ $bill->statusBadgeClass() }}">
                                <span class="status-dot"></span>
                                <span>{{ $bill->statusLabel() }}</span>
                            </span>
                        </td>
                        <td class="text-end">
                            <a href="{{ route('school.finance.bills.show', $bill) }}" class="btn-ghost">Detail</a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="aplika-list-divider d-md-none">
            @foreach($arrears as $bill)
                <div class="aplika-list-row">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <div class="min-w-0">
                            <div class="fw-semibold text-truncate">{{ $bill->student?->full_name }}</div>
                            <div class="text-meta tabular-nums">{{ $bill->feeType?->name }} &middot; {{ $bill->period_label }}</div>
                        </div>
                        <span class="status-pill {{ $bill->statusBadgeClass() }}">
                            <span class="status-dot"></span>
                            <span>{{ $bill->statusLabel() }}</span>
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-1 tabular-nums">
                        <span class="fw-semibold text-aplika-danger">Rp {{ number_format($bill->remainingAmount(), 0, ',', '.') }}</span>
                        <a href="{{ route('school.finance.bills.show', $bill) }}" class="btn-ghost">Detail</a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
