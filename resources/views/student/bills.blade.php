@extends('layouts.student')

@section('title', 'Tagihan SPP')

@section('content')
<div class="card card-aplika">
    @if($bills->isEmpty())
        <div class="card-body text-center py-5 text-meta-sm">Tidak ada tagihan.</div>
    @else
        <div class="table-responsive d-none d-md-block">
            <table class="table table-aplika">
                <thead>
                <tr>
                    <th>Tagihan</th>
                    <th>Periode</th>
                    <th>Jatuh tempo</th>
                    <th class="text-end">Sisa</th>
                    <th>Status</th>
                    <th class="text-end">Dokumen</th>
                </tr>
                </thead>
                <tbody>
                @foreach($bills as $bill)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $bill->feeType?->name }}</div>
                            <div class="text-meta tabular-nums">{{ $bill->bill_number }}</div>
                        </td>
                        <td class="tabular-nums">{{ $bill->period_label ?? '-' }}</td>
                        <td class="tabular-nums">{{ $bill->due_date?->format('d M Y') ?? '-' }}</td>
                        <td class="text-end tabular-nums fw-semibold">Rp {{ number_format($bill->remainingAmount(), 0, ',', '.') }}</td>
                        <td><span class="status-pill {{ $bill->statusBadgeClass() }}"><span class="status-dot"></span><span>{{ $bill->statusLabel() }}</span></span></td>
                        <td class="text-end text-nowrap">
                            <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                <a href="{{ route('student.bills.invoice-pdf', $bill) }}" target="_blank" class="btn btn-sm btn-aplika-secondary">
                                    <i class="bi bi-file-earmark-text me-1"></i> Invoice
                                </a>
                                @foreach($bill->payments as $pay)
                                    <a href="{{ route('student.payments.receipt-pdf', $pay) }}" target="_blank" class="btn btn-sm btn-aplika-secondary" title="Kwitansi {{ $pay->receipt_number }}">
                                        <i class="bi bi-receipt me-1"></i> Kwitansi
                                    </a>
                                @endforeach
                            </div>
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
                            <div class="fw-semibold text-truncate">{{ $bill->feeType?->name }}</div>
                            <div class="text-meta tabular-nums">{{ $bill->bill_number }} &middot; {{ $bill->period_label ?? '-' }}</div>
                        </div>
                        <span class="status-pill {{ $bill->statusBadgeClass() }}"><span class="status-dot"></span><span>{{ $bill->statusLabel() }}</span></span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-1 mb-2 tabular-nums">
                        <span class="text-meta">Jatuh tempo {{ $bill->due_date?->format('d M Y') ?? '-' }}</span>
                        <span class="fw-semibold">Rp {{ number_format($bill->remainingAmount(), 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex flex-wrap gap-1">
                        <a href="{{ route('student.bills.invoice-pdf', $bill) }}" target="_blank" class="btn btn-sm btn-aplika-secondary">
                            <i class="bi bi-file-earmark-text me-1"></i> Invoice
                        </a>
                        @foreach($bill->payments as $pay)
                            <a href="{{ route('student.payments.receipt-pdf', $pay) }}" target="_blank" class="btn btn-sm btn-aplika-secondary">
                                <i class="bi bi-receipt me-1"></i> Kwitansi {{ $pay->receipt_number }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
