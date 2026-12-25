@extends('layouts.app')

@section('title', 'Perpanjangan langganan')

@section('content')
<div class="aplika-form-container">
    <div class="card card-aplika">
        <div class="card-body p-4 p-md-5">
            <div class="mb-3">
                <span class="status-pill status-danger">
                    <span class="status-dot"></span>
                    <span>Akses dikunci &middot; {{ $school?->status?->label() ?? 'Nonaktif' }}</span>
                </span>
            </div>

            <h2 class="aplika-page-title mb-2">Perpanjangan langganan diperlukan</h2>
            <p class="text-meta-sm mb-4">
                {{ $school?->lockReason() ?? 'Masa berlaku langganan sekolah telah berakhir.' }}
            </p>

            <div class="info-callout mb-4">
                <strong class="text-dark">Data Sekolah Tetap Tersimpan Aman:</strong>
                Seluruh data siswa, guru, PPDB, surat, dan keuangan
                <strong>{{ $school?->name }}</strong> tidak dihapus dan aktif kembali setelah pembayaran dikonfirmasi.
            </div>

            @if($school)
                <div class="row g-3 border-top border-bottom py-3 mb-4">
                    <div class="col-md-4">
                        <div class="text-meta mb-1">Sekolah</div>
                        <div class="fw-semibold">{{ $school->name }}</div>
                        <div class="text-meta tabular-nums">NPSN {{ $school->npsn_or_code }}</div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-meta mb-1">Paket terakhir</div>
                        <div class="fw-semibold">Paket {{ $school->plan?->name ?? '-' }}</div>
                        <div class="text-meta tabular-nums">TA {{ $school->active_academic_year }}</div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-meta mb-1">Tanggal berakhir</div>
                        <div class="fw-semibold text-aplika-danger tabular-nums">
                            {{ $school->effectiveExpiresAt()?->format('d M Y') ?? '-' }}
                        </div>
                        <div class="text-meta">{{ $school->status->label() }}</div>
                    </div>
                </div>
            @endif

            @if($unpaidInvoices->isNotEmpty())
                <h3 class="aplika-section-title mb-3">Tagihan menunggu pembayaran</h3>
                <div class="border-top border-bottom mb-4">
                    <div class="table-responsive d-none d-md-block">
                        <table class="table table-aplika">
                            <thead>
                            <tr>
                                <th>No. tagihan</th>
                                <th>Paket</th>
                                <th>Siklus</th>
                                <th class="text-end">Nominal</th>
                                <th>Status</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($unpaidInvoices as $inv)
                                <tr>
                                    <td class="fw-semibold tabular-nums">{{ $inv->invoice_number }}</td>
                                    <td><span class="plan-tag">{{ $inv->plan?->name }}</span></td>
                                    <td>{{ $inv->billing_cycle->label() }}</td>
                                    <td class="text-end tabular-nums fw-medium">Rp {{ number_format((float) $inv->amount, 0, ',', '.') }}</td>
                                    <td>
                                        <span class="status-pill {{ $inv->status->badgeClass() }}">
                                            <span class="status-dot"></span>
                                            <span>{{ $inv->status->label() }}</span>
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="aplika-list-divider d-md-none">
                        @foreach($unpaidInvoices as $inv)
                            <div class="aplika-list-row px-0">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <div>
                                        <div class="fw-semibold tabular-nums">{{ $inv->invoice_number }}</div>
                                        <div class="text-meta">{{ $inv->plan?->name }} &middot; {{ $inv->billing_cycle->label() }}</div>
                                    </div>
                                    <span class="status-pill {{ $inv->status->badgeClass() }}">
                                        <span class="status-dot"></span>
                                        <span>{{ $inv->status->label() }}</span>
                                    </span>
                                </div>
                                <div class="fw-semibold tabular-nums">Rp {{ number_format((float) $inv->amount, 0, ',', '.') }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="text-meta-sm">
                Hubungi tim <strong>Aplika</strong> untuk konfirmasi pembayaran dan aktivasi kembali akses sekolah.
            </div>
        </div>
    </div>
</div>
@endsection
