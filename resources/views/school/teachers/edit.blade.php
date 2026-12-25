@extends('layouts.app')

@section('title', 'Ubah guru / staf')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Perbarui data {{ $teacher->full_name }}.</div>
    <a href="{{ route('school.teachers.index') }}" class="btn btn-aplika-secondary">Kembali ke daftar</a>
</div>

<div class="aplika-form-container">
    <div class="card card-aplika">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('school.teachers.update', $teacher) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="row g-3 mb-4">
                    <div class="col-md-7">
                        <label class="form-label">Nama lengkap (beserta gelar) <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" value="{{ old('full_name', $teacher->full_name) }}" class="form-control" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">NIP / NUPTK</label>
                        <input type="text" name="nip_or_nuptk" value="{{ old('nip_or_nuptk', $teacher->nip_or_nuptk) }}" class="form-control tabular-nums">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">Jabatan <span class="text-danger">*</span></label>
                        <input type="text" name="position" value="{{ old('position', $teacher->position) }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">No. telepon / WhatsApp</label>
                        <input type="text" name="phone" value="{{ old('phone', $teacher->phone) }}" class="form-control tabular-nums">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            <option value="active" @selected(old('status', $teacher->status) === 'active')>Aktif</option>
                            <option value="inactive" @selected(old('status', $teacher->status) === 'inactive')>Nonaktif</option>
                        </select>
                    </div>
                    <div class="col-12 border-top pt-3 mt-2">
                        <label class="form-label">Akun login guru (Dashboard Guru &amp; QR Absensi)</label>
                        @if($teacher->user)
                            <div class="info-callout info-callout-neutral mb-2 py-2 px-3 small">
                                Terhubung ke akun: <strong>{{ $teacher->user->name }}</strong> ({{ $teacher->user->email }})
                            </div>
                        @endif
                        <select name="account_mode" id="teacherAccountMode" class="form-select form-select-sm mb-2">
                            <option value="keep" @selected(old('account_mode', 'keep') === 'keep')>{{ $teacher->user ? 'Pertahankan tautan saat ini' : 'Tetap tanpa akun login' }}</option>
                            <option value="existing" @selected(old('account_mode') === 'existing')>Tautkan ke akun staf yang sudah ada</option>
                            <option value="create" @selected(old('account_mode') === 'create')>Buat akun login guru baru</option>
                            @if($teacher->user)
                                <option value="none" @selected(old('account_mode') === 'none')>Putuskan tautan akun</option>
                            @endif
                        </select>
                        <div id="accountExistingWrap" class="mb-2 d-none">
                            <select name="user_id" class="form-select form-select-sm">
                                <option value="">Pilih akun staf...</option>
                                @foreach($availableUsers as $u)
                                    <option value="{{ $u->id }}" @selected((int) old('user_id', $teacher->user_id) === $u->id)>{{ $u->name }} ({{ $u->email }} &middot; {{ $u->role->label() }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div id="accountCreateWrap" class="row g-2 d-none">
                            <div class="col-md-6">
                                <input type="email" name="account_email" value="{{ old('account_email') }}" class="form-control form-control-sm" placeholder="Email login guru baru">
                            </div>
                            <div class="col-md-6">
                                <input type="text" name="account_password" value="{{ old('account_password') }}" class="form-control form-control-sm" placeholder="Kata sandi sementara (min. 8 karakter)">
                            </div>
                        </div>
                    </div>
                    <div class="col-12 border-top pt-3 mt-2">
                        <label class="form-label">Foto profil <span class="text-meta">(opsional)</span></label>
                        <div class="d-flex flex-wrap align-items-center gap-3">
                            @if($teacher->photoUrl())
                                <img src="{{ $teacher->photoUrl() }}" alt="Foto {{ $teacher->full_name }}" class="photo-thumb-3x4">
                            @endif
                            <div class="flex-grow-1" style="min-width: 220px;">
                                <input type="file" name="photo" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                                <div class="form-text">JPG/PNG/WebP maks. 2 MB. Otomatis dikompres dan disimpan privat.</div>
                                @if($teacher->photoUrl())
                                    <div class="form-check mt-2">
                                        <input class="form-check-input" type="checkbox" name="remove_photo" id="remove_photo" value="1">
                                        <label class="form-check-label text-meta text-aplika-danger" for="remove_photo">Hapus foto saat ini</label>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('school.teachers.index') }}" class="btn btn-aplika-secondary">Batal</a>
                    <button type="submit" class="btn btn-aplika-primary">Simpan perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
