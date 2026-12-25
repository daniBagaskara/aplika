@extends('layouts.app')

@section('title', 'Tambah Akun Pengguna Sekolah')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Tambah Akun Pengguna Baru</h1>
        <div class="text-muted small">
            Sisa kuota Paket {{ $school->plan?->name }}:
            <strong>{{ $usage['users_used'] }} / {{ $usage['users_max'] ?? '∞' }}</strong> akun terpakai.
        </div>
    </div>
    <a href="{{ route('school.users.index') }}" class="btn btn-light border">Kembali ke Daftar</a>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card card-aplika">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('school.users.store') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="name" value="{{ old('name') }}" class="form-control" placeholder="Nama Staf / Guru" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Alamat Email Login <span class="text-danger">*</span></label>
                            <input type="email" name="email" value="{{ old('email') }}" class="form-control" placeholder="staf@sekolah.sch.id" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Peran di Sekolah <span class="text-danger">*</span></label>
                            <select name="role" class="form-select" required>
                                @foreach($roles as $roleOption)
                                    <option value="{{ $roleOption->value }}" @selected(old('role') === $roleOption->value)>
                                        {{ $roleOption->label() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6 d-flex align-items-end">
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" @checked(old('is_active', true))>
                                <label class="form-check-label fw-medium" for="is_active">
                                    Aktifkan akun ini agar langsung dapat login
                                </label>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Kata Sandi <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control" placeholder="Minimal 8 karakter" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Ulangi Kata Sandi <span class="text-danger">*</span></label>
                            <input type="password" name="password_confirmation" class="form-control" placeholder="Ketik ulang kata sandi" required>
                        </div>

                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="must_change_password" id="must_change_password" value="1" @checked(old('must_change_password', true))>
                                <label class="form-check-label fw-medium" for="must_change_password">
                                    Wajibkan pengguna mengganti kata sandi default saat login pertama
                                </label>
                            </div>
                        </div>

                        <div class="col-12 d-flex gap-2 pt-2">
                            <button type="submit" class="btn btn-aplika-primary px-4">Simpan Akun Pengguna</button>
                            <a href="{{ route('school.users.index') }}" class="btn btn-light border">Batal</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
