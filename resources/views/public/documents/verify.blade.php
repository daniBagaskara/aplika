<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Verifikasi Dokumen — Aplika</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('assets/images/aplika-logo.jpg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/aplika.css') }}?v={{ filemtime(public_path('assets/css/aplika.css')) }}">
</head>
<body>
<div class="container aplika-receipt-container py-5">
    <div class="d-flex align-items-center justify-content-center gap-2 mb-4">
        <img src="{{ asset('assets/images/aplika-logo.jpg') }}" alt="Aplika" style="width: 34px; height: 34px; border-radius: 9px;">
        <div class="fw-bold fs-5" style="color: #0B1F3A;">Aplika <span class="text-meta fw-semibold">&middot; Verifikasi Resmi</span></div>
    </div>

    <div class="card card-aplika">
        <div class="card-body p-4 p-md-5">
            @if($valid && $payload)
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 border-bottom pb-3 mb-4">
                    <div>
                        <div class="text-meta mb-1">{{ $payload['doc_type'] }}</div>
                        <h1 class="aplika-page-title mb-1">Dokumen Terverifikasi Asli</h1>
                        <div class="text-meta-sm tabular-nums">Kode HMAC: <strong>{{ $payload['code'] }}</strong></div>
                    </div>
                    <span class="status-pill {{ $payload['status_class'] }}">
                        <span class="status-dot"></span><span>{{ $payload['status_label'] }}</span>
                    </span>
                </div>

                <div class="info-callout mb-4">
                    Bandingkan <strong>nominal resmi dari server</strong> di bawah ini dengan dokumen fisik / PDF di tangan Anda. Jika nominal atau nama berbeda, berarti dokumen telah dimodifikasi.
                </div>

                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="detail-kv-label">Nomor dokumen</div>
                        <div class="detail-kv-value fw-semibold tabular-nums">{{ $payload['doc_number'] }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="detail-kv-label">{{ $payload['date_label'] }}</div>
                        <div class="detail-kv-value tabular-nums">{{ $payload['date_value'] }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="detail-kv-label">Penerbit resmi</div>
                        <div class="detail-kv-value">{{ $payload['issuer'] }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="detail-kv-label">Pihak terkait</div>
                        <div class="detail-kv-value">{{ $payload['recipient'] }}</div>
                    </div>
                    <div class="col-12">
                        <div class="detail-kv-label">Rincian layanan / tagihan</div>
                        <div class="detail-kv-value">{{ $payload['detail'] }}</div>
                    </div>
                    <div class="col-12 border-top pt-3">
                        <div class="detail-kv-label">Nominal resmi di database Aplika</div>
                        <div class="fs-5 fw-bold tabular-nums" style="color: #0B1F3A;">{{ $payload['amount'] }}</div>
                    </div>
                </div>
            @else
                <div class="text-center py-4">
                    <span class="status-pill status-danger mb-3"><span class="status-dot"></span><span>Tidak Valid</span></span>
                    <h1 class="aplika-page-title mb-2">Tanda Tangan Dokumen Tidak Cocok</h1>
                    <p class="text-meta-sm mb-0">
                        Kode verifikasi <strong class="tabular-nums">{{ $token }}</strong> tidak cocok dengan arsip resmi Aplika.
                        Hati-hati terhadap kemungkinan pemalsuan atau perubahan dokumen.
                    </p>
                </div>
            @endif
        </div>
    </div>

    <div class="text-center mt-4">
        <span class="text-meta">Didukung oleh <a href="{{ route('home') }}" target="_blank" rel="noopener" class="fw-semibold text-decoration-none text-aplika-primary">Aplika — Portal Sekolah</a></span>
    </div>
</div>
</body>
</html>
