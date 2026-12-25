@extends('layouts.app')

@section('title', 'Tambah guru / staf')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Tambahkan data pendidik atau tenaga kependidikan baru.</div>
    <a href="{{ route('school.teachers.index') }}" class="btn btn-aplika-secondary">Kembali ke daftar</a>
</div>

<div class="aplika-form-container">
    <div class="card card-aplika">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('school.teachers.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="row g-3 mb-4">
                    <div class="col-md-7">
                        <label class="form-label">Nama lengkap (beserta gelar) <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" value="{{ old('full_name') }}" class="form-control" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">NIP / NUPTK</label>
                        <input type="text" name="nip_or_nuptk" value="{{ old('nip_or_nuptk') }}" class="form-control tabular-nums">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">Jabatan <span class="text-danger">*</span></label>
                        <input type="text" name="position" value="{{ old('position', 'Guru Kelas') }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">No. telepon / WhatsApp</label>
                        <input type="text" name="phone" value="{{ old('phone') }}" class="form-control tabular-nums">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            <option value="active" @selected(old('status', 'active') === 'active')>Aktif</option>
                            <option value="inactive" @selected(old('status') === 'inactive')>Nonaktif</option>
                        </select>
                    </div>
                    <div class="col-12 border-top pt-3 mt-2">
                        <label class="form-label">Foto profil <span class="text-meta">(opsional)</span></label>
                        <input type="file" name="photo" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                        <div class="form-text">JPG/PNG/WebP maks. 2 MB. Otomatis dikompres dan disimpan privat.</div>
                    </div>
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('school.teachers.index') }}" class="btn btn-aplika-secondary">Batal</a>
                    <button type="submit" class="btn btn-aplika-primary">Simpan guru / staf</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
