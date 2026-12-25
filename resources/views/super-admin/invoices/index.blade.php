@extends('layouts.app')

@section('title', 'Tagihan')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Tagihan langganan sekolah dan konfirmasi pelunasan.</div>
    <a href="{{ route('super-admin.invoices.create') }}" class="btn btn-aplika-primary">
        <i class="bi bi-plus-lg me-1"></i> Buat tagihan
    </a>
</div>

<div class="card card-aplika mb-3">
    <div class="card-body card-body-compact">
        <form method="GET" action="{{ route('super-admin.invoices.index') }}" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label">Sekolah</label>
                <select name="school_id" class="form-select form-select-sm js-select2" data-placeholder="Semua sekolah" data-allow-clear="true">
                    <option value="">Semua sekolah</option>
                    @foreach($schools as $sch)
                        <option value="{{ $sch->id }}" @selected((string) request('school_id') === (string) $sch->id)>
                            {{ $sch->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Status pembayaran</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua status</option>
                    @foreach(\App\Enums\InvoiceStatus::cases() as $st)
                        <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-aplika-primary w-100">Terapkan</button>
                <a href="{{ route('super-admin.invoices.index') }}" class="btn btn-sm btn-aplika-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card card-aplika">
    @if($invoices->isEmpty())
        <div class="card-body text-center py-5">
            <div class="text-meta-sm mb-3">Belum ada tagihan untuk filter ini.</div>
            <a href="{{ route('super-admin.invoices.create') }}" class="btn btn-aplika-primary">Buat tagihan</a>
        </div>
    @else
        <div class="table-responsive d-none d-md-block">
            <table class="table table-aplika">
                <thead>
                <tr>
                    <th>No. tagihan</th>
                    <th>Sekolah</th>
                    <th>Paket &amp; siklus</th>
                    <th>Periode</th>
                    <th>Nominal</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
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
                            <a href="{{ route('super-admin.schools.show', $inv->school_id) }}" class="fw-medium text-decoration-none text-dark">
                                {{ $inv->school?->name ?? '-' }}
                            </a>
                        </td>
                        <td>
                            <span class="plan-tag">{{ $inv->plan?->name ?? '-' }}</span>
                            <div class="text-meta mt-1">{{ $inv->billing_cycle->label() }}</div>
                        </td>
                        <td class="tabular-nums text-nowrap text-meta-sm">
                            {{ $inv->period_start?->format('d M Y') ?? '-' }} &ndash; {{ $inv->period_end?->format('d M Y') ?? '-' }}
                        </td>
                        <td class="fw-semibold tabular-nums text-nowrap">Rp {{ number_format((float) $inv->amount, 0, ',', '.') }}</td>
                        <td class="text-nowrap">
                            <span class="status-pill {{ $inv->status->badgeClass() }}">
                                <span class="status-dot"></span>
                                <span>{{ $inv->status->label() }}</span>
                            </span>
                            @if($inv->paid_at)
                                <div class="text-meta tabular-nums mt-1">{{ $inv->paid_at->format('d M Y H:i') }}</div>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <div class="d-inline-flex gap-1 align-items-center">
                                <a href="{{ route('super-admin.invoices.pdf', $inv) }}" target="_blank" class="btn btn-sm btn-aplika-secondary" title="Unduh {{ $inv->status === \App\Enums\InvoiceStatus::Paid ? 'Kwitansi' : 'Invoice' }} PDF">
                                    <i class="bi bi-file-earmark-pdf me-1"></i> {{ $inv->status === \App\Enums\InvoiceStatus::Paid ? 'Kwitansi' : 'Invoice' }}
                                </a>
                                @if($inv->status === \App\Enums\InvoiceStatus::Unpaid)
                                    <form method="POST" action="{{ route('super-admin.invoices.mark-paid', $inv) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-aplika-primary">Tandai lunas</button>
                                    </form>
                                    <form method="POST" action="{{ route('super-admin.invoices.cancel', $inv) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-aplika-secondary text-danger">Batalkan</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="aplika-list-divider d-md-none">
            @foreach($invoices as $inv)
                <div class="aplika-list-row">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div class="min-w-0">
                            <div class="fw-semibold tabular-nums">{{ $inv->invoice_number }}</div>
                            <div class="text-meta-sm text-truncate">{{ $inv->school?->name ?? '-' }}</div>
                        </div>
                        <span class="status-pill {{ $inv->status->badgeClass() }}">
                            <span class="status-dot"></span>
                            <span>{{ $inv->status->label() }}</span>
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2 tabular-nums">
                        <span class="plan-tag">{{ $inv->plan?->name ?? '-' }} &middot; {{ $inv->billing_cycle->label() }}</span>
                        <span class="fw-semibold">Rp {{ number_format((float) $inv->amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="aplika-mobile-actions pt-1">
                        <a href="{{ route('super-admin.invoices.pdf', $inv) }}" target="_blank" class="btn btn-sm btn-aplika-secondary">
                            <i class="bi bi-file-earmark-pdf me-1"></i> {{ $inv->status === \App\Enums\InvoiceStatus::Paid ? 'Kwitansi' : 'Invoice' }}
                        </a>
                        @if($inv->status === \App\Enums\InvoiceStatus::Unpaid)
                            <form method="POST" action="{{ route('super-admin.invoices.mark-paid', $inv) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-aplika-primary">Tandai lunas</button>
                            </form>
                            <form method="POST" action="{{ route('super-admin.invoices.cancel', $inv) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-aplika-secondary text-danger">Batalkan</button>
                            </form>
                        @endif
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
