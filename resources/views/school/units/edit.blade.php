@extends('layouts.app')

@section('title', 'Ubah unit yayasan')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Perbarui data unit {{ $unit->name }}.</div>
    <a href="{{ route('school.units.index') }}" class="btn btn-aplika-secondary">Kembali ke daftar</a>
</div>

<div class="aplika-form-container">
    <div class="card card-aplika">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('school.units.update', $unit) }}">
                @csrf
                @method('PUT')
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label">Kode unit <span class="text-danger">*</span></label>
                        <input type="text" name="code" value="{{ old('code', $unit->code) }}" class="form-control tabular-nums" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">Nama unit <span class="text-danger">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $unit->name) }}" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Jenjang <span class="text-danger">*</span></label>
                        <input type="text" name="level" value="{{ old('level', $unit->level) }}" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Kepala unit / koordinator</label>
                        <input type="text" name="head_name" value="{{ old('head_name', $unit->head_name) }}" class="form-control">
                    </div>
                    <div class="col-md-6 d-flex align-items-end">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" @checked(old('is_active', $unit->is_active))>
                            <label class="form-check-label" for="is_active">Unit aktif beroperasi</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Alamat / lokasi unit</label>
                        <textarea name="address" rows="2" class="form-control">{{ old('address', $unit->address) }}</textarea>
                    </div>
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('school.units.index') }}" class="btn btn-aplika-secondary">Batal</a>
                    <button type="submit" class="btn btn-aplika-primary">Simpan perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
