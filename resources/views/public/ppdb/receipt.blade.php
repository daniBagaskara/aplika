<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Bukti Pendaftaran {{ $applicant->registration_code }} — {{ $school->name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/aplika.css') }}">
</head>
<body>
<div class="container aplika-receipt-container py-4 py-md-5">
    @if(session('success'))
        <div class="alert-aplika alert-aplika-success mb-3 no-print">
            <div><i class="bi bi-check-circle me-2"></i>{{ session('success') }}</div>
        </div>
    @endif

    <div class="card card-aplika">
        <div class="card-body p-4 p-md-5">
            <div class="d-flex justify-content-between align-items-start gap-2 border-bottom pb-3 mb-4">
                <div>
                    <h1 class="aplika-page-title">{{ $school->name }}</h1>
                    <div class="text-meta-sm tabular-nums">Bukti pendaftaran PPDB TA {{ $school->active_academic_year }}</div>
                </div>
                <span class="status-pill status-active">
                    <span class="status-dot"></span>
                    <span>Tercatat</span>
                </span>
            </div>

            <div class="info-callout text-center py-3 mb-4">
                <div class="text-meta mb-1">Kode pendaftaran Anda (simpan baik-baik)</div>
                <div class="receipt-code-value tabular-nums">{{ $applicant->registration_code }}</div>
                <div class="text-meta mt-1">Gunakan kode ini + nomor WhatsApp untuk cek status &amp; melengkapi berkas.</div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-6">
                    <div class="text-meta mb-1">Calon siswa</div>
                    <div class="fw-semibold">{{ $applicant->full_name }}</div>
                </div>
                <div class="col-6">
                    <div class="text-meta mb-1">Jalur / gelombang</div>
                    <div class="fw-medium">{{ $applicant->wave_or_track }}</div>
                </div>
                <div class="col-6">
                    <div class="text-meta mb-1">Jenis kelamin</div>
                    <div class="fw-medium">{{ $applicant->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</div>
                </div>
                <div class="col-6">
                    <div class="text-meta mb-1">Berkas terunggah</div>
                    <div class="fw-medium tabular-nums">{{ $applicant->documents->count() }} berkas</div>
                </div>
                <div class="col-6">
                    <div class="text-meta mb-1">Orang tua / wali</div>
                    <div class="fw-medium">{{ $applicant->parent_name }}</div>
                </div>
                <div class="col-6">
                    <div class="text-meta mb-1">Telepon / WhatsApp</div>
                    <div class="fw-medium tabular-nums">{{ $applicant->parent_phone }}</div>
                </div>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 no-print">
                <a href="{{ route('ppdb.public.status', $school->ppdb_token) }}" class="btn btn-aplika-secondary">
                    <i class="bi bi-search me-1"></i> Cek status &amp; berkas
                </a>
                <div class="d-flex gap-2">
                    <a href="{{ route('ppdb.public.form', $school->ppdb_token) }}" class="btn btn-aplika-secondary">Daftar baru</a>
                    <button type="button" onclick="window.print()" class="btn btn-aplika-primary">
                        <i class="bi bi-printer me-1"></i> Cetak bukti
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="text-center mt-4 no-print">
        <span class="text-meta">Didukung oleh <a href="{{ route('home') }}" target="_blank" rel="noopener" class="fw-semibold text-decoration-none text-aplika-primary">Aplika — Portal Sekolah</a></span>
    </div>
</div>
</body>
</html>
