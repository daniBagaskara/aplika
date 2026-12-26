<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>PPDB {{ $school->name }} — Aplika</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('assets/images/aplika-logo.jpg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/aplika.css') }}">
</head>
<body>
<div class="container py-4 py-md-5" style="max-width: 860px;">
    <div class="card card-aplika mb-4">
        <div class="card-body p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                @if($school->logoUrl())
                    <img src="{{ $school->logoUrl() }}" alt="Logo {{ $school->name }}" class="school-logo-header">
                @else
                    <span class="aplika-brand-mark aplika-brand-mark-lg"><img src="{{ asset('assets/images/aplika-logo.jpg') }}" alt="Aplika"></span>
                @endif
                <div>
                    <h1 class="aplika-page-title mb-1">{{ $school->name }}</h1>
                    <div class="text-meta-sm tabular-nums">Penerimaan Peserta Didik Baru &middot; TA {{ $school->active_academic_year }}</div>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="status-pill status-active"><span class="status-dot"></span><span>Dibuka</span></span>
                <a href="{{ route('ppdb.public.status', $school->ppdb_token) }}" class="btn btn-sm btn-aplika-secondary">
                    <i class="bi bi-search me-1"></i> Cek status / berkas
                </a>
            </div>
        </div>
    </div>

    <div class="info-callout mb-4">
        <strong class="text-dark">Tidak perlu membuat akun.</strong>
        Isi formulir di bawah ini (berkas dapat diunggah sekarang atau menyusul lewat menu <strong>Cek status / berkas</strong> menggunakan kode pendaftaran &amp; nomor WhatsApp).
    </div>

    @if($errors->any())
        <div class="alert-aplika alert-aplika-danger mb-4" role="alert">
            <div>
                <div class="fw-semibold mb-1">Periksa kembali data pendaftaran:</div>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('ppdb.public.store', $school->ppdb_token) }}" enctype="multipart/form-data">
        @csrf
        <div class="d-none" aria-hidden="true">
            <label for="website_url">Jangan diisi</label>
            <input type="text" name="website_url" id="website_url" value="" tabindex="-1" autocomplete="off">
        </div>

        <!-- 1. Identitas Calon Siswa -->
        <div class="card card-aplika mb-3">
            <div class="card-header"><h2 class="aplika-section-title">1. Identitas calon siswa</h2></div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label">Nama lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" value="{{ old('full_name') }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Jenis kelamin <span class="text-danger">*</span></label>
                        <select name="gender" class="form-select" required>
                            <option value="L" @selected(old('gender') === 'L')>Laki-laki</option>
                            <option value="P" @selected(old('gender') === 'P')>Perempuan</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label">NISN (opsional)</label>
                        <input type="text" name="nisn" value="{{ old('nisn') }}" class="form-control tabular-nums" placeholder="10 digit">
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label">NIK siswa (opsional)</label>
                        <input type="text" name="nik" value="{{ old('nik') }}" class="form-control tabular-nums" placeholder="16 digit">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Agama</label>
                        <select name="religion" class="form-select">
                            <option value="">Pilih agama</option>
                            @foreach(['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Khonghucu'] as $rel)
                                <option value="{{ $rel }}" @selected(old('religion') === $rel)>{{ $rel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tempat lahir</label>
                        <input type="text" name="birth_place" value="{{ old('birth_place') }}" class="form-control" placeholder="Kota / Kabupaten">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tanggal lahir</label>
                        <input type="date" name="birth_date" value="{{ old('birth_date') }}" class="form-control tabular-nums">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Asal sekolah (SD/MI/TK)</label>
                        <input type="text" name="origin_school" value="{{ old('origin_school') }}" class="form-control" placeholder="Nama sekolah asal">
                    </div>

                    @if(isset($waves) && $waves->isNotEmpty())
                        <div class="col-12">
                            <label class="form-label">Pilih gelombang / jalur pendaftaran <span class="text-danger">*</span></label>
                            <select name="ppdb_wave_id" class="form-select" required>
                                @foreach($waves as $w)
                                    <option value="{{ $w->id }}" @selected((int) old('ppdb_wave_id') === $w->id)>
                                        {{ $w->name }} &mdash; Jalur {{ $w->track }} (sisa kuota: {{ $w->remainingQuota() }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- 2. Orang Tua / Wali -->
        <div class="card card-aplika mb-3">
            <div class="card-header"><h2 class="aplika-section-title">2. Data orang tua / wali &amp; kontak</h2></div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Nama ayah kandung</label>
                        <input type="text" name="father_name" value="{{ old('father_name') }}" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Nama ibu kandung</label>
                        <input type="text" name="mother_name" value="{{ old('mother_name') }}" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Nama kontak / wali <span class="text-danger">*</span></label>
                        <input type="text" name="parent_name" value="{{ old('parent_name') }}" class="form-control" placeholder="Untuk verifikasi & surat" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">No. WhatsApp / HP <span class="text-danger">*</span></label>
                        <input type="text" name="parent_phone" value="{{ old('parent_phone') }}" class="form-control tabular-nums" placeholder="08xxxxxxxxxx" required>
                        <div class="form-text">Dipakai untuk cek status pendaftaran.</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Email orang tua (opsional)</label>
                        <input type="email" name="parent_email" value="{{ old('parent_email') }}" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Pekerjaan orang tua</label>
                        <input type="text" name="parent_occupation" value="{{ old('parent_occupation') }}" class="form-control">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Alamat tempat tinggal lengkap</label>
                        <input type="text" name="address" value="{{ old('address') }}" class="form-control" placeholder="Jalan, RT/RW, Kelurahan, Kecamatan, Kota">
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Unggah Berkas Pendaftaran -->
        <div class="card card-aplika mb-4">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h2 class="aplika-section-title">3. Unggah berkas pendaftaran</h2>
                <span class="plan-tag">PDF / JPG / PNG &middot; maks. 3 MB</span>
            </div>
            <div class="card-body p-4">
                <p class="text-meta-sm mb-3">
                    Unggah berkas yang sudah tersedia. Berkas yang belum siap dapat disusulkan nanti lewat halaman <strong>Cek status / berkas</strong>.
                </p>
                <div class="row g-3">
                    @foreach($documentTypes as $docKey => $meta)
                        <div class="col-md-6">
                            <label class="form-label d-flex align-items-center gap-2 mb-1">
                                <span>{{ $meta['label'] }}</span>
                                @if($meta['required_hint'])
                                    <span class="plan-tag">Wajib dilengkapi</span>
                                @else
                                    <span class="text-meta">Opsional</span>
                                @endif
                            </label>
                            <input type="file" name="documents[{{ $docKey }}]" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                            <div class="form-text">{{ $meta['description'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <span class="text-meta">Didukung oleh <a href="{{ route('home') }}" target="_blank" rel="noopener" class="fw-semibold text-decoration-none text-aplika-primary">Aplika — Portal Sekolah</a> &middot; Data &amp; berkas disimpan privat.</span>
            <button type="submit" class="btn btn-aplika-primary px-4 py-2">
                <i class="bi bi-send me-1"></i> Kirim pendaftaran
            </button>
        </div>
    </form>
</div>
</body>
</html>
