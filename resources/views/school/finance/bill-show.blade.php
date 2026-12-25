@extends('layouts.app')

@section('title', 'Detail tagihan')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle tabular-nums">
        {{ $bill->bill_number }} &middot; {{ $bill->student?->full_name }} ({{ $bill->period_label }})
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('school.finance.bills.invoice-pdf', $bill) }}" target="_blank" class="btn btn-aplika-secondary">
            <i class="bi bi-file-earmark-pdf me-1"></i> Cetak invoice
        </a>
        <a href="{{ route('school.finance.index') }}" class="btn btn-aplika-secondary">Kembali</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card card-aplika mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="aplika-section-title">Rincian tagihan</h2>
                <span class="status-pill {{ $bill->statusBadgeClass() }}">
                    <span class="status-dot"></span>
                    <span>{{ $bill->statusLabel() }}</span>
                </span>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="text-meta mb-1">Siswa</div>
                        <div class="fw-semibold">{{ $bill->student?->full_name }}</div>
                        <div class="text-meta tabular-nums">NIS {{ $bill->student?->nis }} &middot; {{ $bill->student?->academicClass?->name ?? 'Tanpa rombel' }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-meta mb-1">Komponen &amp; periode</div>
                        <div class="fw-semibold">{{ $bill->feeType?->name }}</div>
                        <div class="text-meta tabular-nums">{{ $bill->period_label }}</div>
                    </div>
                    <div class="col-4">
                        <div class="text-meta mb-1">Total</div>
                        <div class="fw-bold tabular-nums">Rp {{ number_format($bill->netAmount(), 0, ',', '.') }}</div>
                    </div>
                    <div class="col-4">
                        <div class="text-meta mb-1">Dibayar</div>
                        <div class="fw-bold text-aplika-active tabular-nums">Rp {{ number_format((float) $bill->paid_amount, 0, ',', '.') }}</div>
                    </div>
                    <div class="col-4">
                        <div class="text-meta mb-1">Sisa</div>
                        <div class="fw-bold text-aplika-danger tabular-nums">Rp {{ number_format($bill->remainingAmount(), 0, ',', '.') }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card card-aplika">
            <div class="card-header"><h2 class="aplika-section-title">Riwayat pembayaran</h2></div>
            @if($bill->payments->isEmpty())
                <div class="card-body text-meta-sm">Belum ada pembayaran tercatat.</div>
            @else
                <div class="table-responsive d-none d-md-block">
                    <table class="table table-aplika">
                        <thead>
                        <tr>
                            <th>No. kwitansi</th>
                            <th>Tanggal</th>
                            <th>Metode</th>
                            <th>Nominal</th>
                            <th class="text-end">Kwitansi</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($bill->payments as $pay)
                            <tr>
                                <td class="fw-semibold tabular-nums">{{ $pay->receipt_number }}</td>
                                <td class="tabular-nums">{{ $pay->payment_date->format('d M Y') }}</td>
                                <td><span class="plan-tag">{{ $pay->methodLabel() }}</span></td>
                                <td class="fw-semibold tabular-nums">Rp {{ number_format((float) $pay->amount, 0, ',', '.') }}</td>
                                <td class="text-end">
                                    <a href="{{ route('school.finance.payments.receipt-pdf', $pay) }}" target="_blank" class="btn-ghost">PDF</a>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="aplika-list-divider d-md-none">
                    @foreach($bill->payments as $pay)
                        <div class="aplika-list-row">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                <div>
                                    <div class="fw-semibold tabular-nums">{{ $pay->receipt_number }}</div>
                                    <div class="text-meta tabular-nums">{{ $pay->payment_date->format('d M Y') }} &middot; {{ $pay->methodLabel() }}</div>
                                </div>
                                <a href="{{ route('school.finance.payments.receipt-pdf', $pay) }}" target="_blank" class="btn-ghost">PDF</a>
                            </div>
                            <div class="fw-semibold tabular-nums">Rp {{ number_format((float) $pay->amount, 0, ',', '.') }}</div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card card-aplika">
            <div class="card-header"><h2 class="aplika-section-title">Catat pembayaran</h2></div>
            <div class="card-body p-4">
                @if($bill->remainingAmount() <= 0)
                    <div class="status-pill status-active">
                        <span class="status-dot"></span><span>Tagihan sudah lunas</span>
                    </div>
                @elseif(auth()->user()->hasRole('school_admin', 'treasurer'))
                    <form method="POST" action="{{ route('school.finance.bills.payments.store', $bill) }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Nominal (Rp) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="1" max="{{ $bill->remainingAmount() }}" name="amount" value="{{ old('amount', $bill->remainingAmount()) }}" class="form-control tabular-nums" required>
                            <div class="form-text tabular-nums">Maks. Rp {{ number_format($bill->remainingAmount(), 0, ',', '.') }}</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tanggal <span class="text-danger">*</span></label>
                            <input type="date" name="payment_date" value="{{ old('payment_date', now()->toDateString()) }}" class="form-control tabular-nums" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Metode <span class="text-danger">*</span></label>
                            <select name="payment_method" class="form-select" required>
                                <option value="cash" @selected(old('payment_method', 'cash') === 'cash')>Tunai</option>
                                <option value="transfer" @selected(old('payment_method') === 'transfer')>Transfer bank</option>
                                <option value="qris" @selected(old('payment_method') === 'qris')>QRIS</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Catatan</label>
                            <textarea name="notes" rows="2" class="form-control" placeholder="Opsional">{{ old('notes') }}</textarea>
                        </div>
                        <button type="submit" class="btn btn-aplika-primary w-100">Simpan pembayaran</button>
                    </form>
                @else
                    <div class="text-meta-sm">Pencatatan pembayaran hanya untuk Bendahara atau Admin Sekolah.</div>
                @endif
            </div>
        </div>

        @if($school->hasFeature('finance_scholarship_advanced') && auth()->user()->hasRole('school_admin', 'treasurer'))
            <div class="card card-aplika mt-3">
                <div class="card-header"><h2 class="aplika-section-title">Potongan / beasiswa</h2></div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('school.finance.bills.discount', $bill) }}">
                        @csrf
                        @method('PATCH')
                        <div class="mb-3">
                            <label class="form-label">Nominal potongan (Rp)</label>
                            <input type="number" step="0.01" min="0" max="{{ $bill->amount }}" name="discount_amount" value="{{ old('discount_amount', $bill->discount_amount) }}" class="form-control tabular-nums" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Keterangan</label>
                            <input type="text" name="discount_note" value="{{ old('discount_note', $bill->discount_note) }}" class="form-control" placeholder="Mis. Beasiswa prestasi 50%">
                        </div>
                        <button type="submit" class="btn btn-aplika-secondary w-100">Terapkan potongan</button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
