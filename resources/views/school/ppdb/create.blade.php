@extends('layouts.app')

@section('title', 'Tambah pendaftar PPDB')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Catat pendaftaran calon siswa baru secara langsung melalui operator sekolah.</div>
    <a href="{{ route('school.ppdb.index') }}" class="btn btn-aplika-secondary">Kembali ke daftar</a>
</div>

<div class="aplika-form-container">
    <div class="card card-aplika">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('school.ppdb.store') }}">
                @csrf
                <div class="row g-3 mb-4">
                    <div class="col-md-8">
                        <label class="form-label">Nama lengkap calon siswa <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" value="{{ old('full_name') }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Jenis kelamin <span class="text-danger">*</span></label>
                        <select name="gender" class="form-select" required>
                            <option value="L" @selected(old('gender') === 'L')>Laki-laki (L)</option>
                            <option value="P" @selected(old('gender') === 'P')>Perempuan (P)</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tanggal lahir</label>
                        <input type="date" name="birth_date" value="{{ old('birth_date') }}" class="form-control tabular-nums">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Nama orang tua / wali <span class="text-danger">*</span></label>
                        <input type="text" name="parent_name" value="{{ old('parent_name') }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">No. telepon / WhatsApp <span class="text-danger">*</span></label>
                        <input type="text" name="parent_phone" value="{{ old('parent_phone') }}" class="form-control tabular-nums" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Gelombang / jalur pendaftaran</label>
                        <input type="text" name="wave_or_track" value="{{ old('wave_or_track', $school->ppdb_wave_label) }}" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Alamat</label>
                        <textarea name="address" rows="2" class="form-control">{{ old('address') }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Catatan panitia</label>
                        <textarea name="notes" rows="2" class="form-control">{{ old('notes') }}</textarea>
                    </div>
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('school.ppdb.index') }}" class="btn btn-aplika-secondary">Batal</a>
                    <button type="submit" class="btn btn-aplika-primary">Simpan pendaftar</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
