@extends('layouts.app')

@section('title', 'Buat tagihan')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Terbitkan tagihan langganan bulanan, semesteran, atau tahunan.</div>
    <a href="{{ route('super-admin.invoices.index') }}" class="btn btn-aplika-secondary">Kembali</a>
</div>

<div class="aplika-form-container">
    <div class="card card-aplika">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('super-admin.invoices.store') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Sekolah <span class="text-danger">*</span></label>
                        <select name="school_id" class="form-select js-select2" data-placeholder="Cari dan pilih sekolah..." required>
                            <option value="">Pilih sekolah</option>
                            @foreach($schools as $sch)
                                <option value="{{ $sch->id }}"
                                        @selected((int) old('school_id', $selectedSchoolId) === $sch->id)>
                                    {{ $sch->name }} (NPSN {{ $sch->npsn_or_code }} &middot; {{ $sch->plan?->name }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Paket <span class="text-danger">*</span></label>
                        <select name="plan_id" class="form-select" required>
                            @foreach($plans as $plan)
                                <option value="{{ $plan->id }}" @selected((int) old('plan_id') === $plan->id)>
                                    {{ $plan->name }} (Rp {{ number_format((float) $plan->monthly_price, 0, ',', '.') }}/bln)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Siklus tagihan <span class="text-danger">*</span></label>
                        <select name="billing_cycle" class="form-select" required>
                            @foreach(\App\Enums\BillingCycle::cases() as $cycle)
                                <option value="{{ $cycle->value }}" @selected(old('billing_cycle', 'monthly') === $cycle->value)>
                                    {{ $cycle->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Nominal kustom (opsional)</label>
                        <input type="number" step="0.01" min="0" name="amount" value="{{ old('amount') }}" class="form-control tabular-nums" placeholder="Otomatis sesuai harga paket">
                    </div>

                    <div class="col-12">
                        <label class="form-label">Catatan</label>
                        <textarea name="notes" rows="2" class="form-control" placeholder="Mis. transfer bank atau perpanjangan tahun ajaran">{{ old('notes') }}</textarea>
                    </div>

                    <div class="col-12">
                        <div class="info-callout">
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" name="mark_paid_now" id="mark_paid_now" value="1" @checked(old('mark_paid_now'))>
                                <label class="form-check-label fw-medium text-dark" for="mark_paid_now">
                                    Pembayaran sudah diterima — tandai lunas dan perpanjang akses sekarang
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 d-flex justify-content-end gap-2 pt-2">
                        <a href="{{ route('super-admin.invoices.index') }}" class="btn btn-aplika-secondary">Batal</a>
                        <button type="submit" class="btn btn-aplika-primary">Simpan tagihan</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
