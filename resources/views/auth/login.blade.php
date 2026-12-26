<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>Masuk — Aplika</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('assets/images/aplika-logo.jpg') }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}?v=2">
    <meta name="theme-color" content="#0D9488">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Aplika">
    <link rel="apple-touch-icon" href="{{ asset('assets/images/icon-maskable-192.png') }}?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/aplika.css') }}">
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

            <h1 class="h5 fw-semibold mb-4">Masuk</h1>

            @if(session('success'))
                <div class="alert-aplika alert-aplika-success py-2 px-3 mb-3">
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            @if($errors->any())
                <div class="alert-aplika alert-aplika-danger py-2 px-3 mb-3">
                    <div>{{ $errors->first() }}</div>
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}">
                @csrf
                <div class="mb-3">
                    <label for="identity" class="form-label">Email / NIS</label>
                    <input type="text"
                           id="identity"
                           name="identity"
                           value="{{ old('identity', old('email')) }}"
                           class="form-control"
                           placeholder="nama@sekolah.sch.id atau NIS"
                           required
                           autofocus>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="password" class="form-label mb-0">Kata sandi</label>
                        <a href="{{ route('password.request') }}" class="small text-decoration-none text-aplika-primary fw-medium">Lupa kata sandi?</a>
                    </div>
                    <input type="password"
                           id="password"
                           name="password"
                           class="form-control"
                           required>
                </div>

                <div class="mb-3">
                    <a class="small text-decoration-none text-muted" data-bs-toggle="collapse" href="#schoolCodeWrap" role="button" aria-expanded="{{ old('school_code') ? 'true' : 'false' }}">
                        Kode sekolah (opsional)
                    </a>
                    <div class="collapse mt-2 {{ old('school_code') ? 'show' : '' }}" id="schoolCodeWrap">
                        <input type="text" name="school_code" value="{{ old('school_code') }}" class="form-control form-control-sm" placeholder="NPSN / kode sekolah">
                    </div>
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                    <label class="form-check-label text-meta-sm" for="remember">Ingat saya</label>
                </div>

                <button type="submit" class="btn btn-aplika-primary w-100 py-2">Masuk</button>
                <button type="button" class="btn btn-aplika-secondary w-100 py-2 mt-2 d-none js-pwa-install-btn">
                    <i class="bi bi-phone me-1"></i> Pasang Aplika di HP (PWA)
                </button>
            </form>
            <div class="text-center mt-4 pt-2 border-top">
                <a href="{{ route('home') }}" class="small text-decoration-none text-muted">&larr; Kembali ke Beranda Aplika</a>
            </div>
        </div>
    </div>
</div>
<script src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('assets/js/aplika.js') }}?v={{ filemtime(public_path('assets/js/aplika.js')) }}"></script>
</body>
</html>
