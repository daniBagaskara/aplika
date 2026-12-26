<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Verifikasi Surat {{ $code }} — Aplika</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('assets/images/aplika-logo.jpg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/aplika.css') }}">
</head>
<body>
<div class="container aplika-receipt-container py-5">
    <div class="card card-aplika">
        <div class="card-body p-4 p-md-5">
            @if($letter)
                <div class="d-flex justify-content-between align-items-start gap-2 border-bottom pb-3 mb-4">
                    <div>
                        <h1 class="aplika-page-title mb-1">Dokumen Terverifikasi</h1>
                        <div class="text-meta-sm tabular-nums">Kode verifikasi: <strong>{{ $letter->verification_code }}</strong></div>
                    </div>
                    <span class="status-pill status-active">
                        <span class="status-dot"></span><span>Asli</span>
                    </span>
                </div>

                <div class="row g-3">
                    <div class="col-12">
                        <div class="text-meta mb-1">Diterbitkan oleh</div>
                        <div class="fw-semibold">{{ $letter->school?->name }}</div>
                        @if($letter->school?->npsn_or_code)
                            <div class="text-meta tabular-nums">NPSN {{ $letter->school->npsn_or_code }}</div>
                        @endif
                    </div>
                    <div class="col-sm-6">
                        <div class="text-meta mb-1">Nomor surat</div>
                        <div class="fw-semibold tabular-nums">{{ $letter->letter_number }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-meta mb-1">Tanggal surat</div>
                        <div class="fw-medium tabular-nums">{{ \App\Support\IndonesianFormat::date($letter->letter_date) }}</div>
                    </div>
                    <div class="col-12">
                        <div class="text-meta mb-1">Perihal / Jenis</div>
                        <div class="fw-semibold">{{ $letter->subject }}</div>
                    </div>
                    @if($letter->student)
                        <div class="col-sm-6">
                            <div class="text-meta mb-1">Atas nama siswa</div>
                            <div class="fw-medium">{{ $letter->student->full_name }}</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-meta mb-1">Kelas</div>
                            <div class="fw-medium">{{ $letter->student->academicClass?->name ?? '-' }}</div>
                        </div>
                    @endif
                </div>
            @else
                <div class="text-center py-4">
                    <span class="status-pill status-danger mb-3"><span class="status-dot"></span><span>Tidak ditemukan</span></span>
                    <h1 class="aplika-page-title mb-2">Kode Surat Tidak Terdaftar</h1>
                    <p class="text-meta-sm mb-0">Kode <strong>{{ $code }}</strong> tidak ditemukan dalam arsip resmi Aplika.</p>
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
