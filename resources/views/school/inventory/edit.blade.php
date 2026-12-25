@extends('layouts.app')

@section('title', 'Ubah aset inventaris')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle tabular-nums">Perbarui data aset {{ $asset->asset_code }} &mdash; {{ $asset->name }}.</div>
    <a href="{{ route('school.inventory.index') }}" class="btn btn-aplika-secondary">Kembali ke daftar</a>
</div>

<div class="aplika-form-container">
    <div class="card card-aplika">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('school.inventory.update', $asset) }}">
                @csrf
                @method('PUT')
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label">Kode barang <span class="text-danger">*</span></label>
                        <input type="text" name="asset_code" value="{{ old('asset_code', $asset->asset_code) }}" class="form-control tabular-nums" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Nama barang / aset <span class="text-danger">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $asset->name) }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Kategori</label>
                        <input type="text" name="category" value="{{ old('category', $asset->category) }}" class="form-control">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">Lokasi ruangan <span class="text-danger">*</span></label>
                        <input type="text" name="location" value="{{ old('location', $asset->location) }}" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Jumlah unit <span class="text-danger">*</span></label>
                        <input type="number" min="1" name="quantity" value="{{ old('quantity', $asset->quantity) }}" class="form-control tabular-nums" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Kondisi <span class="text-danger">*</span></label>
                        <select name="condition" class="form-select" required>
                            @foreach($conditions as $key => $label)
                                <option value="{{ $key }}" @selected(old('condition', $asset->condition) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Penanggung jawab</label>
                        <input type="text" name="person_in_charge" value="{{ old('person_in_charge', $asset->person_in_charge) }}" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tanggal perolehan</label>
                        <input type="date" name="acquired_at" value="{{ old('acquired_at', $asset->acquired_at?->format('Y-m-d')) }}" class="form-control tabular-nums">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Nilai perolehan (Rp)</label>
                        <input type="number" step="0.01" min="0" name="acquisition_cost" value="{{ old('acquisition_cost', $asset->acquisition_cost) }}" class="form-control tabular-nums">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Catatan</label>
                        <textarea name="notes" rows="2" class="form-control">{{ old('notes', $asset->notes) }}</textarea>
                    </div>
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('school.inventory.index') }}" class="btn btn-aplika-secondary">Batal</a>
                    <button type="submit" class="btn btn-aplika-primary">Simpan perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
