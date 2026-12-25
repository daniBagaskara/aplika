@extends('layouts.app')

@section('title', 'Detail pendaftar PPDB')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle tabular-nums">
        {{ $applicant->full_name }} &middot; Kode {{ $applicant->registration_code }}
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('school.ppdb.index') }}" class="btn btn-aplika-secondary">Kembali ke daftar</a>
        @if($canVerification)
            <a href="{{ route('school.ppdb.receipt-pdf', $applicant) }}" target="_blank" class="btn btn-aplika-secondary">
                <i class="bi bi-printer me-1"></i> Cetak bukti PDF
            </a>
        @endif
        @if(auth()->user()->isSchoolAdmin())
            <a href="{{ route('school.ppdb.edit', $applicant) }}" class="btn btn-aplika-primary">Ubah status / data</a>
        @endif
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card card-aplika mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="aplika-section-title">Biodata calon siswa</h2>
                <span class="status-pill {{ $applicant->admissionBadgeClass() }}">
                    <span class="status-dot"></span>
                    <span>{{ $applicant->admissionLabel() }}</span>
                </span>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-6 col-md-4">
                        <div class="text-meta mb-1">Kode pendaftaran</div>
                        <div class="fw-semibold tabular-nums">{{ $applicant->registration_code }}</div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="text-meta mb-1">Gelombang / jalur</div>
                        <div class="fw-medium">{{ $applicant->wave_or_track }}</div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="text-meta mb-1">Agama</div>
                        <div class="fw-medium">{{ $applicant->religion ?: '-' }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-meta mb-1">Nama lengkap</div>
                        <div class="fw-semibold">{{ $applicant->full_name }}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-meta mb-1">NISN</div>
                        <div class="fw-medium tabular-nums">{{ $applicant->nisn ?: '-' }}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-meta mb-1">NIK</div>
                        <div class="fw-medium tabular-nums">{{ $applicant->nik ?: '-' }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-meta mb-1">Tempat, tanggal lahir &amp; JK</div>
                        <div class="fw-medium tabular-nums">
                            {{ $applicant->birth_place ?: '-' }}{{ $applicant->birth_date ? ', '.$applicant->birth_date->format('d M Y') : '' }} &middot; {{ $applicant->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-meta mb-1">Asal sekolah</div>
                        <div class="fw-medium">{{ $applicant->origin_school ?: '-' }}</div>
                    </div>
                    <div class="col-6 col-md-6">
                        <div class="text-meta mb-1">Ayah / Ibu kandung</div>
                        <div class="fw-medium">{{ $applicant->father_name ?: '-' }} / {{ $applicant->mother_name ?: '-' }}</div>
                    </div>
                    <div class="col-6 col-md-6">
                        <div class="text-meta mb-1">Wali &amp; WhatsApp</div>
                        <div class="fw-medium tabular-nums">{{ $applicant->parent_name }} ({{ $applicant->parent_phone }})</div>
                    </div>
                    @if($applicant->parent_email || $applicant->parent_occupation)
                        <div class="col-md-6">
                            <div class="text-meta mb-1">Email / Pekerjaan</div>
                            <div class="fw-medium">{{ $applicant->parent_email ?: '-' }} &middot; {{ $applicant->parent_occupation ?: '-' }}</div>
                        </div>
                    @endif
                    <div class="col-12">
                        <div class="text-meta mb-1">Alamat</div>
                        <div class="fw-medium">{{ $applicant->address ?? '-' }}</div>
                    </div>
                    @if($canVerification)
                        <div class="col-6 col-md-6">
                            <div class="text-meta mb-1">Status berkas</div>
                            <div class="fw-medium">{{ $applicant->documentLabel() }}</div>
                        </div>
                        <div class="col-6 col-md-6">
                            <div class="text-meta mb-1">Biaya pendaftaran</div>
                            <div class="fw-medium">{{ $applicant->paymentLabel() }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Berkas Pendaftar -->
        <div class="card card-aplika">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="aplika-section-title">Berkas persyaratan ({{ $applicant->documents->count() }})</h2>
            </div>
            @php
                $docsByType = $applicant->documents->keyBy('document_type');
            @endphp
            <div class="aplika-list-divider">
                @foreach($documentTypes as $docKey => $meta)
                    @php
                        $doc = $docsByType->get($docKey);
                    @endphp
                    <div class="aplika-list-row">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                            <div class="min-w-0">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="fw-semibold">{{ $meta['label'] }}</span>
                                    @if($doc)
                                        <span class="status-pill {{ $doc->statusBadgeClass() }}">
                                            <span class="status-dot"></span><span>{{ $doc->statusLabel() }}</span>
                                        </span>
                                    @else
                                        <span class="text-meta">Belum diunggah</span>
                                    @endif
                                </div>
                                @if($doc)
                                    <div class="text-meta mt-1">
                                        {{ $doc->original_name }} &middot; {{ $doc->formattedSize() }}
                                    </div>
                                @endif
                            </div>
                            @if($doc)
                                <a href="{{ route('school.ppdb.documents.view', [$applicant, $doc]) }}" target="_blank" class="btn btn-sm btn-aplika-secondary flex-shrink-0">
                                    <i class="bi bi-eye me-1"></i> Lihat
                                </a>
                            @endif
                        </div>

                        @if($doc && auth()->user()->isSchoolAdmin())
                            <form method="POST" action="{{ route('school.ppdb.documents.verify', [$applicant, $doc]) }}" class="row g-2 align-items-center">
                                @csrf
                                @method('PATCH')
                                <div class="col-sm-4">
                                    <select name="status" class="form-select form-select-sm">
                                        <option value="pending" @selected($doc->status === 'pending')>Menunggu cek</option>
                                        <option value="verified" @selected($doc->status === 'verified')>Terverifikasi</option>
                                        <option value="revision" @selected($doc->status === 'revision')>Perlu perbaikan</option>
                                    </select>
                                </div>
                                <div class="col-sm-5">
                                    <input type="text" name="note" value="{{ $doc->note }}" class="form-control form-control-sm" placeholder="Catatan (jika perlu revisi)">
                                </div>
                                <div class="col-sm-3">
                                    <button type="submit" class="btn btn-sm btn-aplika-secondary w-100">Simpan</button>
                                </div>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card card-aplika">
            <div class="card-header">
                <h2 class="aplika-section-title">Konversi ke siswa aktif</h2>
            </div>
            <div class="card-body p-4">
                @if($applicant->convertedStudent)
                    <div class="info-callout mb-3">
                        <div class="fw-semibold text-aplika-active mb-1">Sudah dikonversi menjadi siswa aktif</div>
                        <div class="text-meta-sm tabular-nums">
                            NIS: <strong class="text-dark">{{ $applicant->convertedStudent->nis }}</strong><br>
                            Rombel: {{ $applicant->convertedStudent->academicClass?->name ?? 'Belum ditempatkan' }}
                        </div>
                    </div>
                    <a href="{{ route('school.students.show', $applicant->convertedStudent) }}" class="btn btn-aplika-secondary w-100">
                        Lihat profil siswa
                    </a>
                @elseif($applicant->admission_status !== \App\Models\PpdbApplicant::ADMISSION_ACCEPTED)
                    <div class="text-meta-sm mb-3">
                        Konversi hanya dapat dilakukan setelah status diubah menjadi <strong>Diterima</strong>.
                    </div>
                    @if(auth()->user()->isSchoolAdmin())
                        <a href="{{ route('school.ppdb.edit', $applicant) }}" class="btn btn-aplika-secondary w-100">
                            Ubah status seleksi
                        </a>
                    @endif
                @elseif(auth()->user()->isSchoolAdmin())
                    <form method="POST" action="{{ route('school.ppdb.convert', $applicant) }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">NIS siswa (opsional)</label>
                            <input type="text" name="nis" value="{{ old('nis') }}" class="form-control tabular-nums" placeholder="Kosongkan untuk otomatis">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tempatkan ke rombel (opsional)</label>
                            <select name="class_id" class="form-select js-select2" data-placeholder="Pilih rombel..." data-allow-clear="true">
                                <option value=""></option>
                                @foreach($classes as $class)
                                    <option value="{{ $class->id }}">{{ $class->name }} (TA {{ $class->academic_year }})</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn btn-aplika-primary w-100">
                            Konversi menjadi siswa aktif
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
