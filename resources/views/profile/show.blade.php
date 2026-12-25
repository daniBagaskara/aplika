@extends('layouts.app')

@section('title', 'Profil saya')

@section('content')
@php
    $parts = preg_split('/\s+/', trim($user->name)) ?: [];
    $initials = strtoupper(mb_substr($parts[0] ?? 'A', 0, 1).mb_substr($parts[1] ?? '', 0, 1));
@endphp

<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Kelola identitas akun dan keamanan kata sandi Anda.</div>
    <a href="{{ $user->isSuperAdmin() ? route('super-admin.dashboard') : route('dashboard') }}" class="btn btn-aplika-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="card card-aplika mb-3">
    <div class="card-body p-4">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <div class="detail-avatar">{{ $initials }}</div>
                <div class="min-w-0">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <h2 class="h5 fw-bold mb-0 text-truncate">{{ $user->name }}</h2>
                        <span class="plan-tag">{{ $user->role->label() }}</span>
                    </div>
                    <div class="text-meta-sm text-truncate">{{ $user->email }}</div>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-3 gap-md-4">
                @if($user->school)
                    <div>
                        <div class="detail-kv-label">Sekolah</div>
                        <div class="detail-kv-value fw-semibold">{{ $user->school->name }}</div>
                    </div>
                @endif
                <div>
                    <div class="detail-kv-label">Terakhir ganti sandi</div>
                    <div class="detail-kv-value tabular-nums">
                        {{ $user->password_changed_at ? \App\Support\IndonesianFormat::dateTime($user->password_changed_at) : 'Belum pernah diganti' }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card card-aplika h-100">
            <div class="card-header"><h3 class="aplika-section-title mb-0">Informasi profil</h3></div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label">Nama lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email login</label>
                        <input type="email" value="{{ $user->email }}" class="form-control" disabled>
                        <div class="form-text">Perubahan email login dilakukan oleh administrator.</div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Peran akun</label>
                        <input type="text" value="{{ $user->role->label() }}" class="form-control" disabled>
                    </div>
                    <button type="submit" class="btn btn-aplika-primary">Simpan profil</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card card-aplika h-100">
            <div class="card-header"><h3 class="aplika-section-title mb-0">Ganti kata sandi</h3></div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('profile.password') }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label">Kata sandi saat ini <span class="text-danger">*</span></label>
                        <input type="password" name="current_password" class="form-control" autocomplete="current-password" required>
                    </div>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label">Kata sandi baru <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control" minlength="8" autocomplete="new-password" required>
                            <div class="form-text">Minimal 8 karakter, gunakan kombinasi huruf dan angka.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Konfirmasi kata sandi baru <span class="text-danger">*</span></label>
                            <input type="password" name="password_confirmation" class="form-control" minlength="8" autocomplete="new-password" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-aplika-primary">Perbarui kata sandi</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
