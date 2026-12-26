<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>Ganti Kata Sandi Default — Aplika</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('assets/images/aplika-logo.jpg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/aplika.css') }}?v={{ filemtime(public_path('assets/css/aplika.css')) }}">
</head>
<body>
<div class="auth-screen">
    <div class="auth-card">
        <div class="p-4 p-md-5">
            <div class="d-flex flex-column align-items-center text-center mb-4">
                <img src="{{ asset('assets/images/aplika-logo.jpg') }}" alt="Logo Aplika" class="auth-logo mb-2">
                <div class="auth-brand-name">Aplika</div>
                <div class="text-meta">Portal Sekolah</div>
            </div>

            <h1 class="h5 fw-semibold mb-2">Buat kata sandi baru</h1>
            <p class="text-meta-sm mb-4">
                Halo <strong>{{ $user->name }}</strong>. Demi keamanan akun, ganti kata sandi default/sementara Anda sebelum melanjutkan.
            </p>

            @if(session('warning'))
                <div class="info-callout mb-3">{{ session('warning') }}</div>
            @endif

            @if($errors->any())
                <div class="alert-aplika alert-aplika-danger py-2 px-3 mb-3">
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('password.force.update') }}">
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <label for="current_password" class="form-label">Kata sandi saat ini / sementara</label>
                    <input type="password" id="current_password" name="current_password" class="form-control" required autofocus>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Kata sandi baru</label>
                    <input type="password" id="password" name="password" class="form-control" minlength="8" required>
                    <div class="form-text">Minimal 8 karakter dan berbeda dari kata sandi sebelumnya.</div>
                </div>
                <div class="mb-4">
                    <label for="password_confirmation" class="form-label">Konfirmasi kata sandi baru</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" minlength="8" required>
                </div>
                <button type="submit" class="btn btn-aplika-primary w-100 py-2">Simpan &amp; lanjutkan</button>
            </form>

            <form method="POST" action="{{ route('logout') }}" class="mt-3 text-center">
                @csrf
                <button type="submit" class="btn-ghost text-muted small">Keluar dari akun</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
