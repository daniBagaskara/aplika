@extends('layouts.app')

@section('title', 'Tagihan & Invoice Aplika')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Riwayat invoice dan kwitansi langganan Aplika untuk {{ $school->name }}.</div>
    <span class="plan-tag">{{ $school->plan?->name ?? 'Paket' }}</span>
</div>

<div class="card card-aplika">
    @if($invoices->isEmpty())
        <div class="card-body text-center py-5 text-meta-sm">
            Belum ada invoice langganan yang diterbitkan.
        </div>
    @else
        <div class="table-responsive d-none d-md-block">
            <table class="table table-aplika">
                <thead>
                <tr>
                    <th>No. invoice</th>
                    <th>Paket &amp; siklus</th>
                    <th>Periode aktif</th>
                    <th class="text-end">Nominal</th>
                    <th>Status</th>
                    <th class="text-end">Dokumen</th>
                </tr>
                </thead>
                <tbody>
                @foreach($invoices as $inv)
                    <tr>
                        <td class="tabular-nums text-nowrap">
                            <div class="fw-semibold">{{ $inv->invoice_number }}</div>
                            <div class="text-meta">{{ $inv->created_at->format('d M Y') }}</div>
                        </td>
                        <td>
                            <span class="plan-tag">{{ $inv->plan?->name ?? '-' }}</span>
                            <div class="text-meta mt-1">{{ $inv->billing_cycle->label() }}</div>
                        </td>
                        <td class="tabular-nums text-nowrap text-meta-sm">
                            {{ $inv->period_start?->format('d M Y') ?? '-' }} &ndash; {{ $inv->period_end?->format('d M Y') ?? '-' }}
                        </td>
                        <td class="text-end fw-semibold tabular-nums text-nowrap">
                            Rp {{ number_format((float) $inv->amount, 0, ',', '.') }}
                        </td>
                        <td class="text-nowrap">
                            <span class="status-pill {{ $inv->status->badgeClass() }}">
                                <span class="status-dot"></span>
                                <span>{{ $inv->status->label() }}</span>
                            </span>
                            @if($inv->paid_at)
                                <div class="text-meta tabular-nums mt-1">{{ $inv->paid_at->format('d M Y') }}</div>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('school.billing.pdf', $inv) }}" target="_blank" class="btn btn-sm btn-aplika-secondary">
                                <i class="bi bi-file-earmark-pdf me-1"></i> {{ $inv->status === \App\Enums\InvoiceStatus::Paid ? 'Kwitansi' : 'Invoice' }}
                            </a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="aplika-list-divider d-md-none">
            @foreach($invoices as $inv)
                <div class="aplika-list-row">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <div class="min-w-0">
                            <div class="fw-semibold tabular-nums">{{ $inv->invoice_number }}</div>
                            <div class="text-meta">{{ $inv->plan?->name ?? '-' }} &middot; {{ $inv->billing_cycle->label() }}</div>
                        </div>
                        <span class="status-pill {{ $inv->status->badgeClass() }}">
                            <span class="status-dot"></span>
                            <span>{{ $inv->status->label() }}</span>
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-1 tabular-nums">
                        <span class="fw-semibold">Rp {{ number_format((float) $inv->amount, 0, ',', '.') }}</span>
                        <a href="{{ route('school.billing.pdf', $inv) }}" target="_blank" class="btn btn-sm btn-aplika-secondary">
                            <i class="bi bi-file-earmark-pdf me-1"></i> {{ $inv->status === \App\Enums\InvoiceStatus::Paid ? 'Kwitansi' : 'Invoice' }}
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if($invoices->hasPages())
        <div class="card-body border-top py-3">
            {{ $invoices->links() }}
        </div>
    @endif
</div>
@endsection
