@extends('layouts.app')

@section('title', 'Profil sekolah')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Identitas resmi, kop surat, TTD &amp; stempel digital, serta pengaturan PPDB.</div>
    <a href="{{ route('ppdb.public.form', $school->ppdb_token) }}" target="_blank" class="btn btn-aplika-secondary">
        <i class="bi bi-box-arrow-up-right me-1"></i> Formulir PPDB publik
    </a>
</div>

<div class="aplika-form-container">
    <div class="card card-aplika">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('school.settings.update') }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="border-bottom pb-4 mb-4">
                    <h2 class="aplika-section-title mb-3">Identitas &amp; tahun ajaran</h2>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Nama sekolah <span class="text-danger">*</span></label>
                            <input type="text" name="name" value="{{ old('name', $school->name) }}" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">NPSN / kode <span class="text-danger">*</span></label>
                            <input type="text" name="npsn_or_code" value="{{ old('npsn_or_code', $school->npsn_or_code) }}" class="form-control tabular-nums" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Akreditasi</label>
                            <input type="text" name="accreditation" value="{{ old('accreditation', $school->accreditation) }}" class="form-control" placeholder="Mis. A (Unggul)">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">NSS</label>
                            <input type="text" name="nss" value="{{ old('nss', $school->nss) }}" class="form-control tabular-nums" placeholder="Opsional">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tahun ajaran aktif <span class="text-danger">*</span></label>
                            <input type="text" name="active_academic_year" value="{{ old('active_academic_year', $school->active_academic_year) }}" class="form-control tabular-nums" placeholder="2026/2027" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Email resmi</label>
                            <input type="email" name="email" value="{{ old('email', $school->email) }}" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Telepon / WhatsApp</label>
                            <input type="text" name="phone" value="{{ old('phone', $school->phone) }}" class="form-control tabular-nums">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Website</label>
                            <input type="text" name="website" value="{{ old('website', $school->website) }}" class="form-control" placeholder="www.sekolah.sch.id">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Kota penetapan surat</label>
                            <input type="text" name="city" value="{{ old('city', $school->city) }}" class="form-control" placeholder="Mis. Bandung">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Alamat lengkap</label>
                            <input type="text" name="address" value="{{ old('address', $school->address) }}" class="form-control">
                        </div>
                    </div>
                </div>

                <div class="border-bottom pb-4 mb-4">
                    <h2 class="aplika-section-title mb-3">Kop surat resmi &amp; logo</h2>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Nama Yayasan / Pemda &amp; Dinas (baris 1 kop)</label>
                            <input type="text" name="parent_institution" value="{{ old('parent_institution', $school->parent_institution) }}" class="form-control" placeholder="YAYASAN PENDIDIKAN ...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Judul kop cadangan</label>
                            <input type="text" name="letterhead_title" value="{{ old('letterhead_title', $school->letterhead_title) }}" class="form-control" placeholder="Opsional">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Baris alamat kop surat</label>
                            <input type="text" name="letterhead_subtitle" value="{{ old('letterhead_subtitle', $school->letterhead_subtitle ?? $school->address) }}" class="form-control" placeholder="Jl. Pendidikan No. 10, Kec. ..., Kota ...">
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Logo utama (kiri kop)</label>
                            @if($school->logoUrl())
                                <div class="mb-2 info-callout info-callout-neutral text-center py-2">
                                    <img src="{{ $school->logoUrl() }}" alt="Logo Kiri" class="school-logo-thumb">
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="remove_logo" id="remove_logo" value="1">
                                    <label class="form-check-label text-meta text-aplika-danger" for="remove_logo">Hapus logo kiri</label>
                                </div>
                            @endif
                            <input type="file" name="logo" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Logo kedua (kanan kop, opsional)</label>
                            @if($school->secondaryLogoUrl())
                                <div class="mb-2 info-callout info-callout-neutral text-center py-2">
                                    <img src="{{ $school->secondaryLogoUrl() }}" alt="Logo Kanan" class="school-logo-thumb">
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="remove_logo_secondary" id="remove_logo_secondary" value="1">
                                    <label class="form-check-label text-meta text-aplika-danger" for="remove_logo_secondary">Hapus logo kanan</label>
                                </div>
                            @endif
                            <input type="file" name="logo_secondary" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
                        </div>
                    </div>
                </div>

                <div class="border-bottom pb-4 mb-4">
                    <h2 class="aplika-section-title mb-3">TTD &amp; stempel digital</h2>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Tanda tangan Kepsek (PNG transparan disarankan)</label>
                            @if($school->signatureUrl())
                                <div class="mb-2 info-callout info-callout-neutral text-center py-2">
                                    <img src="{{ $school->signatureUrl() }}" alt="TTD Kepsek" class="school-logo-thumb">
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="remove_signature" id="remove_signature" value="1">
                                    <label class="form-check-label text-meta text-aplika-danger" for="remove_signature">Hapus tanda tangan</label>
                                </div>
                            @endif
                            <input type="file" name="signature" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Stempel sekolah (PNG transparan disarankan)</label>
                            @if($school->stampUrl())
                                <div class="mb-2 info-callout info-callout-neutral text-center py-2">
                                    <img src="{{ $school->stampUrl() }}" alt="Stempel Sekolah" class="school-logo-thumb">
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="remove_stamp" id="remove_stamp" value="1">
                                    <label class="form-check-label text-meta text-aplika-danger" for="remove_stamp">Hapus stempel</label>
                                </div>
                            @endif
                            <input type="file" name="stamp" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
                        </div>
                    </div>
                </div>

                <div class="border-bottom pb-4 mb-4">
                    <h2 class="aplika-section-title mb-3">PPDB &amp; ujian</h2>
                    <div class="row g-3 align-items-center">
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="ppdb_open" id="ppdb_open" value="1" @checked(old('ppdb_open', $school->ppdb_open))>
                                <label class="form-check-label fw-medium" for="ppdb_open">Buka formulir PPDB publik</label>
                            </div>
                            <div class="form-text text-break">Link acak aman: <code>{{ route('ppdb.public.form', $school->ppdb_token) }}</code></div>
                            <button type="submit" form="regenerate-ppdb-token-form" class="btn btn-sm btn-aplika-secondary mt-2" onclick="return confirm('Buat ulang link PPDB publik? Tautan lama tidak akan bisa diakses lagi.');">
                                <i class="bi bi-arrow-repeat me-1"></i> Buat ulang link
                            </button>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Label gelombang aktif <span class="text-danger">*</span></label>
                            <input type="text" name="ppdb_wave_label" value="{{ old('ppdb_wave_label', $school->ppdb_wave_label) }}" class="form-control" required>
                        </div>
                        <div class="col-12 mt-2">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="require_paid_for_exam_card" id="require_paid_for_exam_card" value="1" @checked(old('require_paid_for_exam_card', $school->require_paid_for_exam_card))>
                                <label class="form-check-label fw-medium" for="require_paid_for_exam_card">
                                    Wajib bebas tunggakan SPP untuk unduh kartu ujian
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="border-bottom pb-4 mb-4">
                    <input type="hidden" name="attendance_settings_present" value="1">
                    <h2 class="aplika-section-title mb-1">Jam absensi, QR dinamis, hari sekolah &amp; anti-titip-absen</h2>
                    <div class="text-meta mb-3">Mengatur batas jam terlambat, jam pulang, masa berlaku QR, hari masuk efektif, serta perlindungan anti-titip-absen.</div>
                    @php
                        $dayLabels = [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'];
                        $selectedStudentDays = old('student_school_days', $school->effectiveSchoolDays('student'));
                        $selectedTeacherDays = old('teacher_school_days', $school->effectiveSchoolDays('teacher'));
                    @endphp
                    <div class="row g-3 mb-3">
                        <div class="col-6 col-md-3">
                            <label class="form-label">Batas masuk siswa</label>
                            <input type="text" name="attendance_student_in" value="{{ old('attendance_student_in', $school->attendanceInCutoff('student')) }}" class="form-control tabular-nums js-time-24h" placeholder="07:15">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label">Jam pulang siswa</label>
                            <input type="text" name="attendance_student_out" value="{{ old('attendance_student_out', $school->attendanceOutTime('student')) }}" class="form-control tabular-nums js-time-24h" placeholder="14:00">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label">Batas masuk guru</label>
                            <input type="text" name="attendance_teacher_in" value="{{ old('attendance_teacher_in', $school->attendanceInCutoff('teacher')) }}" class="form-control tabular-nums js-time-24h" placeholder="07:00">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label">Jam pulang guru</label>
                            <input type="text" name="attendance_teacher_out" value="{{ old('attendance_teacher_out', $school->attendanceOutTime('teacher')) }}" class="form-control tabular-nums js-time-24h" placeholder="15:00">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Masa berlaku QR dinamis (detik)</label>
                            <input type="number" name="attendance_qr_ttl_seconds" min="15" max="300" value="{{ old('attendance_qr_ttl_seconds', $school->attendanceQrTtl()) }}" class="form-control tabular-nums">
                            <div class="form-text">Disarankan 30 detik (one-time nonce aktif otomatis: 1× scan langsung hangus).</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label d-block">Hari masuk siswa</label>
                            <div class="d-flex flex-wrap gap-2 pt-1">
                                @foreach($dayLabels as $num => $lbl)
                                    <label class="form-check form-check-inline m-0">
                                        <input class="form-check-input" type="checkbox" name="student_school_days[]" value="{{ $num }}" @checked(in_array($num, $selectedStudentDays))>
                                        <span class="form-check-label small">{{ $lbl }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label d-block">Hari masuk guru &amp; staf</label>
                            <div class="d-flex flex-wrap gap-2 pt-1">
                                @foreach($dayLabels as $num => $lbl)
                                    <label class="form-check form-check-inline m-0">
                                        <input class="form-check-input" type="checkbox" name="teacher_school_days[]" value="{{ $num }}" @checked(in_array($num, $selectedTeacherDays))>
                                        <span class="form-check-label small">{{ $lbl }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="info-callout info-callout-neutral p-3 mt-2">
                        <div class="fw-semibold mb-2"><i class="bi bi-shield-lock me-1"></i> Pengamanan Anti-Titip-Absen (Opsional)</div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="attendance_device_lock" id="attendance_device_lock" value="1" @checked(old('attendance_device_lock', $school->attendance_device_lock))>
                                    <label class="form-check-label fw-medium" for="attendance_device_lock">Kunci 1 HP per Akun (Device Binding)</label>
                                </div>
                                <div class="form-text">Akun siswa/guru hanya bisa membuat QR dari 1 perangkat yang terdaftar. Jika ganti HP, Admin/Wali Kelas cukup klik <em>Reset Perangkat</em>.</div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="attendance_geofence_enabled" id="attendance_geofence_enabled" value="1" @checked(old('attendance_geofence_enabled', $school->attendance_geofence_enabled))>
                                    <label class="form-check-label fw-medium" for="attendance_geofence_enabled">Wajib Lokasi GPS di Area Sekolah (Geo-Fencing)</label>
                                </div>
                                <div class="form-text">QR tidak akan terbit jika HP berada di luar radius sekolah (mencegah screenshot QR dari rumah).</div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Latitude Sekolah</label>
                                <input type="text" id="school_lat_input" name="attendance_latitude" value="{{ old('attendance_latitude', $school->attendance_latitude) }}" class="form-control form-control-sm tabular-nums" placeholder="-6.917464">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Longitude Sekolah</label>
                                <input type="text" id="school_lng_input" name="attendance_longitude" value="{{ old('attendance_longitude', $school->attendance_longitude) }}" class="form-control form-control-sm tabular-nums" placeholder="107.619123">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Radius Area (meter)</label>
                                <div class="input-group input-group-sm">
                                    <input type="number" name="attendance_radius_meters" min="30" max="5000" value="{{ old('attendance_radius_meters', $school->attendanceRadiusMeters()) }}" class="form-control tabular-nums">
                                    <button type="button" id="btn-detect-school-loc" class="btn btn-aplika-secondary" title="Isi koordinat dari lokasi saat ini">
                                        <i class="bi bi-geo-alt"></i> Deteksi
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="border-bottom pb-4 mb-4">
                    <h2 class="aplika-section-title mb-1">Rekening bank pembayaran SPP</h2>
                    <div class="text-meta mb-3">Tampil otomatis di PDF Invoice SPP siswa saat tagihan belum lunas (opsional).</div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Nama bank</label>
                            <input type="text" name="bank_name" value="{{ old('bank_name', $school->bank_name) }}" class="form-control" placeholder="BCA / BRI / BSI / Mandiri">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Nomor rekening</label>
                            <input type="text" name="bank_account_number" value="{{ old('bank_account_number', $school->bank_account_number) }}" class="form-control tabular-nums" placeholder="1234567890">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Atas nama</label>
                            <input type="text" name="bank_account_holder" value="{{ old('bank_account_holder', $school->bank_account_holder) }}" class="form-control" placeholder="Yayasan / Sekolah">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Instruksi pembayaran</label>
                            <textarea name="payment_instructions" rows="2" class="form-control" placeholder="Contoh: Cantumkan nama siswa dan NIS pada berita transfer, lalu kirim bukti ke WhatsApp Bendahara.">{{ old('payment_instructions', $school->payment_instructions) }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="aplika-section-title">Penomoran surat &amp; penandatangan</h2>
                        @unless($canLetterAdvanced)
                            <span class="plan-tag">Paket Pro</span>
                        @endunless
                    </div>

                    @if($canLetterAdvanced)
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Format nomor otomatis <span class="text-danger">*</span></label>
                                <input type="text" name="letter_number_format" value="{{ old('letter_number_format', $school->letter_number_format) }}" class="form-control tabular-nums" required>
                                <div class="form-text">Variabel: <code>{seq}</code>, <code>{month_roman}</code>, <code>{month}</code>, <code>{year}</code>.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Jabatan penandatangan <span class="text-danger">*</span></label>
                                <input type="text" name="signatory_title" value="{{ old('signatory_title', $school->signatory_title) }}" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Nama penandatangan &amp; gelar</label>
                                <input type="text" name="signatory_name" value="{{ old('signatory_name', $school->signatory_name) }}" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">NIP / NUPTK</label>
                                <input type="text" name="signatory_nip" value="{{ old('signatory_nip', $school->signatory_nip) }}" class="form-control tabular-nums">
                            </div>
                        </div>
                    @else
                        <div class="info-callout info-callout-neutral">
                            Paket Basic memakai format <code>{seq}/SK/{month_roman}/{year}</code> dan jabatan Kepala Sekolah.
                        </div>
                    @endif
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <button type="submit" class="btn btn-aplika-primary">Simpan pengaturan</button>
                </div>
            </form>
            <form id="regenerate-ppdb-token-form" method="POST" action="{{ route('school.settings.ppdb-token.regenerate') }}" class="d-none">
                @csrf
            </form>
        </div>
    </div>
</div>
@endsection
