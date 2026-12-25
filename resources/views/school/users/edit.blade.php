@extends('layouts.app')

@section('title', 'Ubah Akun Pengguna')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Ubah Data Pengguna: {{ $user->name }}</h1>
        <div class="text-muted small">Perbarui nama, email login, peran akses, atau kata sandi pengguna.</div>
    </div>
    <a href="{{ route('school.users.index') }}" class="btn btn-light border">Kembali ke Daftar</a>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card card-aplika">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('school.users.update', $user) }}">
                    @csrf
                    @method('PUT')
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Alamat Email Login <span class="text-danger">*</span></label>
                            <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Peran di Sekolah <span class="text-danger">*</span></label>
                            <select name="role" class="form-select" required>
                                @foreach($roles as $roleOption)
                                    <option value="{{ $roleOption->value }}" @selected(old('role', $user->role->value) === $roleOption->value)>
                                        {{ $roleOption->label() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6 d-flex align-items-end">
                            @if((int) auth()->id() !== (int) $user->id)
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" @checked(old('is_active', $user->is_active))>
                                    <label class="form-check-label fw-medium" for="is_active">
                                        Akun Aktif
                                    </label>
                                </div>
                            @else
                                <div class="small text-muted mb-2">Status akun Anda yang sedang login selalu aktif.</div>
                            @endif
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Kata Sandi Baru (Opsional)</label>
                            <input type="password" name="password" class="form-control" placeholder="Kosongkan jika tidak diubah">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Ulangi Kata Sandi Baru</label>
                            <input type="password" name="password_confirmation" class="form-control" placeholder="Kosongkan jika tidak diubah">
                        </div>

                        <div class="col-12 d-flex gap-2 pt-2">
                            <button type="submit" class="btn btn-aplika-primary px-4">Simpan Perubahan</button>
                            <a href="{{ route('school.users.index') }}" class="btn btn-light border">Batal</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
