<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>Lupa Kata Sandi — Aplika</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('assets/images/aplika-logo.jpg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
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

            <h1 class="h5 fw-semibold mb-2">Lupa kata sandi</h1>
            <p class="text-meta-sm mb-4">Masukkan email terdaftar. Kami akan mengirim tautan untuk mengatur ulang kata sandi Anda.</p>

            @if(session('status'))
                <div class="alert-aplika alert-aplika-success py-2 px-3 mb-3">
                    <div>{{ session('status') }}</div>
                </div>
            @endif

            @if($errors->any())
                <div class="alert-aplika alert-aplika-danger py-2 px-3 mb-3">
                    <div>{{ $errors->first() }}</div>
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}">
                @csrf
                <div class="mb-4">
                    <label for="email" class="form-label">Email terdaftar</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control" placeholder="nama@sekolah.sch.id" required autofocus>
                </div>

                <button type="submit" class="btn btn-aplika-primary w-100 py-2">Kirim tautan reset</button>
            </form>

            <div class="text-center mt-3">
                <a href="{{ route('login') }}" class="small text-decoration-none text-muted">Kembali ke halaman masuk</a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
