<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Cek Status PPDB {{ $school->name }} — Aplika</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('assets/images/aplika-logo.jpg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/aplika.css') }}">
</head>
<body>
<div class="container py-4 py-md-5" style="max-width: 820px;">
    <div class="card card-aplika mb-4">
        <div class="card-body p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                @if($school->logoUrl())
                    <img src="{{ $school->logoUrl() }}" alt="Logo {{ $school->name }}" class="school-logo-header">
                @else
                    <span class="aplika-brand-mark aplika-brand-mark-lg"><img src="{{ asset('assets/images/aplika-logo.jpg') }}" alt="Aplika"></span>
                @endif
                <div>
                    <h1 class="aplika-page-title mb-1">Cek Status PPDB</h1>
                    <div class="text-meta-sm">{{ $school->name }} &middot; TA {{ $school->active_academic_year }}</div>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('ppdb.public.form', $school->ppdb_token) }}" class="btn btn-sm btn-aplika-secondary">
                    <i class="bi bi-pencil-square me-1"></i> Formulir pendaftaran
                </a>
                @if($applicant)
                    <form method="POST" action="{{ route('ppdb.public.status.logout', $school->ppdb_token) }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-aplika-secondary">Cek kode lain</button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert-aplika alert-aplika-success mb-3">
            <div><i class="bi bi-check-circle me-2"></i>{{ session('success') }}</div>
        </div>
    @endif

    @if($errors->any())
        <div class="alert-aplika alert-aplika-danger mb-3">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(! $applicant)
        <div class="card card-aplika">
            <div class="card-body p-4 p-md-5">
                <h2 class="aplika-section-title mb-2">Masukkan data pendaftar</h2>
                <p class="text-meta-sm mb-4">Tidak perlu akun login. Cukup gunakan kode pendaftaran dan nomor WhatsApp orang tua untuk memantau seleksi atau melengkapi berkas.</p>

                <form method="POST" action="{{ route('ppdb.public.status.check', $school->ppdb_token) }}" class="row g-3">
                    @csrf
                    <div class="col-md-6">
                        <label class="form-label">Kode pendaftaran <span class="text-danger">*</span></label>
                        <input type="text" name="registration_code" value="{{ old('registration_code') }}" class="form-control tabular-nums" placeholder="Contoh: PPDB-2026-A8K2M9Q4" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">No. WhatsApp / HP terdaftar <span class="text-danger">*</span></label>
                        <input type="text" name="parent_phone" value="{{ old('parent_phone') }}" class="form-control tabular-nums" placeholder="08xxxxxxxxxx" required>
                    </div>
                    <div class="col-12 d-flex justify-content-end">
                        <button type="submit" class="btn btn-aplika-primary px-4">Lihat status pendaftaran</button>
                    </div>
                </form>
            </div>
        </div>
    @else
        <!-- Status Summary -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card card-aplika h-100">
                    <div class="card-body">
                        <div class="kpi-label"><i class="bi bi-clipboard-check"></i><span>Status seleksi</span></div>
                        <div class="mt-1">
                            <span class="status-pill {{ $applicant->admissionBadgeClass() }}">
                                <span class="status-dot"></span><span>{{ $applicant->admissionLabel() }}</span>
                            </span>
                        </div>
                        <div class="kpi-meta mt-2 tabular-nums">{{ $applicant->registration_code }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4">
                <div class="card card-aplika h-100">
                    <div class="card-body">
                        <div class="kpi-label"><i class="bi bi-folder2-open"></i><span>Status berkas</span></div>
                        <div class="fw-semibold">{{ $applicant->documentLabel() }}</div>
                        <div class="kpi-meta tabular-nums">{{ $applicant->documents->count() }} berkas terunggah</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4">
                <div class="card card-aplika h-100">
                    <div class="card-body">
                        <div class="kpi-label"><i class="bi bi-wallet2"></i><span>Pembayaran</span></div>
                        <div class="fw-semibold">{{ $applicant->paymentLabel() }}</div>
                        <div class="kpi-meta">{{ $applicant->wave_or_track }}</div>
                    </div>
                </div>
            </div>
        </div>

        @if($applicant->document_note || $applicant->notes)
            <div class="info-callout mb-4">
                <strong class="text-dark">Catatan panitia:</strong>
                {{ $applicant->document_note ?: $applicant->notes }}
            </div>
        @endif

        <!-- Biodata Ringkas -->
        <div class="card card-aplika mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="aplika-section-title">{{ $applicant->full_name }}</h2>
                <a href="{{ route('ppdb.public.receipt', [$school->ppdb_token, $applicant->registration_code]) }}" class="btn-ghost">Cetak bukti</a>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-6 col-md-4">
                        <div class="text-meta">NISN</div>
                        <div class="fw-medium tabular-nums">{{ $applicant->nisn ?: '-' }}</div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="text-meta">Asal sekolah</div>
                        <div class="fw-medium">{{ $applicant->origin_school ?: '-' }}</div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-meta">Kontak orang tua</div>
                        <div class="fw-medium tabular-nums">{{ $applicant->parent_name }} ({{ $applicant->parent_phone }})</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kelola & Upload Berkas -->
        <div class="card card-aplika">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h2 class="aplika-section-title">Berkas persyaratan</h2>
                <span class="plan-tag">PDF / JPG / PNG &middot; maks. 3 MB</span>
            </div>
            <div class="aplika-list-divider">
                @php
                    $docsByType = $applicant->documents->keyBy('document_type');
                @endphp
                @foreach($documentTypes as $docKey => $meta)
                    @php
                        $doc = $docsByType->get($docKey);
                    @endphp
                    <div class="aplika-list-row">
                        <div class="row g-2 align-items-center">
                            <div class="col-md-6">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <span class="fw-semibold">{{ $meta['label'] }}</span>
                                    @if($doc)
                                        <span class="status-pill {{ $doc->statusBadgeClass() }}">
                                            <span class="status-dot"></span><span>{{ $doc->statusLabel() }}</span>
                                        </span>
                                    @elseif($meta['required_hint'])
                                        <span class="status-pill status-neutral"><span>Belum diunggah</span></span>
                                    @else
                                        <span class="text-meta">Opsional</span>
                                    @endif
                                </div>
                                @if($doc)
                                    <div class="text-meta">
                                        {{ $doc->original_name }} &middot; {{ $doc->formattedSize() }}
                                        &middot; <a href="{{ route('ppdb.public.documents.view', [$school->ppdb_token, $doc]) }}" target="_blank" class="text-aplika-primary fw-medium">Lihat file</a>
                                    </div>
                                    @if($doc->note)
                                        <div class="text-meta text-aplika-danger mt-1">Catatan: {{ $doc->note }}</div>
                                    @endif
                                @else
                                    <div class="text-meta">{{ $meta['description'] }}</div>
                                @endif
                            </div>
                            <div class="col-md-6">
                                @php
                                    $uploadLocked = ($doc && $doc->status === \App\Models\PpdbDocument::STATUS_VERIFIED)
                                        || ! $school->ppdb_open
                                        || $applicant->admission_status === \App\Models\PpdbApplicant::ADMISSION_REJECTED
                                        || $applicant->converted_student_id !== null;
                                @endphp
                                @if($uploadLocked)
                                    <div class="text-meta text-md-end">
                                        @if($doc && $doc->status === \App\Models\PpdbDocument::STATUS_VERIFIED)
                                            <i class="bi bi-lock me-1"></i>Berkas sudah diverifikasi &amp; dikunci.
                                        @else
                                            <i class="bi bi-lock me-1"></i>Perubahan berkas sudah ditutup.
                                        @endif
                                    </div>
                                @else
                                    <form method="POST" action="{{ route('ppdb.public.documents.upload', $school->ppdb_token) }}" enctype="multipart/form-data" class="d-flex gap-2 align-items-center">
                                        @csrf
                                        <input type="hidden" name="document_type" value="{{ $docKey }}">
                                        <input type="file" name="document_file" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png" required>
                                        <button type="submit" class="btn btn-sm btn-aplika-secondary flex-shrink-0">
                                            {{ $doc ? 'Ganti' : 'Unggah' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="text-center mt-4">
        <span class="text-meta">Didukung oleh <a href="{{ route('home') }}" target="_blank" rel="noopener" class="fw-semibold text-decoration-none text-aplika-primary">Aplika — Portal Sekolah</a></span>
    </div>
</div>
</body>
</html>
