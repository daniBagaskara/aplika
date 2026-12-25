@extends('layouts.app')

@section('title', $feeType ? 'Ubah jenis tagihan' : 'Tambah jenis tagihan')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Konfigurasi nama komponen biaya dan nominal standar.</div>
    <a href="{{ route('school.finance.fee-types.index') }}" class="btn btn-aplika-secondary">Kembali ke daftar</a>
</div>

<div class="aplika-form-container">
    <div class="card card-aplika">
        <div class="card-body p-4">
            <form method="POST" action="{{ $feeType ? route('school.finance.fee-types.update', $feeType) : route('school.finance.fee-types.store') }}">
                @csrf
                @if($feeType) @method('PUT') @endif
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label">Nama jenis tagihan <span class="text-danger">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $feeType?->name) }}" class="form-control" placeholder="Contoh: SPP Bulanan" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Kategori <span class="text-danger">*</span></label>
                        <select name="category" class="form-select" required>
                            <option value="monthly" @selected(old('category', $feeType?->category ?? 'monthly') === 'monthly')>Bulanan</option>
                            <option value="annual" @selected(old('category', $feeType?->category) === 'annual')>Tahunan</option>
                            <option value="once" @selected(old('category', $feeType?->category) === 'once')>Sekali Bayar</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Nominal standar (Rp) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" name="default_amount" value="{{ old('default_amount', $feeType?->default_amount ?? 350000) }}" class="form-control tabular-nums" required>
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" @checked(old('is_active', $feeType?->is_active ?? true))>
                            <label class="form-check-label" for="is_active">Aktif digunakan untuk penerbitan tagihan baru</label>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('school.finance.fee-types.index') }}" class="btn btn-aplika-secondary">Batal</a>
                    <button type="submit" class="btn btn-aplika-primary">Simpan jenis tagihan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
