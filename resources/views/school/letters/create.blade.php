@extends('layouts.app')

@section('title', 'Buat surat baru')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Tata naskah dinas resmi siap pratinjau dan cetak PDF A4 / F4.</div>
    <a href="{{ route('school.letters.index') }}" class="btn btn-aplika-secondary">Kembali ke daftar</a>
</div>

<form method="POST" action="{{ route('school.letters.store') }}" enctype="multipart/form-data" id="letterForm">
    @csrf
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card card-aplika mb-3">
                <div class="card-header"><h2 class="aplika-section-title">Jenis, layout &amp; nomor surat</h2></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Jenis arsip <span class="text-danger">*</span></label>
                            <select name="letter_type" id="letter_type" class="form-select" required>
                                <option value="template_based" @selected(old('letter_type', 'template_based') === 'template_based')>Surat Resmi (Template)</option>
                                @if($canArchive)
                                    <option value="outgoing" @selected(old('letter_type') === 'outgoing')>Arsip Surat Keluar</option>
                                    <option value="incoming" @selected(old('letter_type') === 'incoming')>Arsip Surat Masuk</option>
                                @endif
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Template bawaan</label>
                            <select name="template_key" id="template_key" class="form-select">
                                @foreach($templates as $key => $tpl)
                                    <option value="{{ $key }}"
                                            data-layout="{{ $tpl['layout'] }}"
                                            data-subject="{{ $tpl['subject'] }}"
                                            data-purpose="{{ $tpl['default_purpose'] }}"
                                            @selected(old('template_key', $selectedTemplate) === $key)>
                                        {{ $tpl['label'] }} ({{ $tpl['layout'] === 'certificate' ? 'Keterangan' : 'Dinas' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        @if($canCustomTemplates && $customTemplates->isNotEmpty())
                            <div class="col-12">
                                <label class="form-label">Atau pakai template mandiri sekolah</label>
                                <select id="custom_template_select" class="form-select">
                                    <option value="">-- Pilih template kustom --</option>
                                    @foreach($customTemplates as $ct)
                                        <option value="{{ $ct->id }}" @selected($selectedCustomTemplate?->id === $ct->id)>
                                            {{ $ct->name }} ({{ $ct->code }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="col-md-4">
                            <label class="form-label">Layout naskah</label>
                            <select name="layout_type" id="layout_type" class="form-select">
                                <option value="certificate" @selected(old('layout_type', $defaultLayout) === 'certificate')>Keterangan / Tugas</option>
                                <option value="official" @selected(old('layout_type', $defaultLayout) === 'official')>Dinas / Undangan</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Nomor surat <span class="text-danger">*</span></label>
                            <input type="text" name="letter_number" value="{{ old('letter_number', $suggestedNumber) }}" class="form-control tabular-nums" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tanggal surat <span class="text-danger">*</span></label>
                            <input type="date" name="letter_date" value="{{ old('letter_date', now()->format('Y-m-d')) }}" class="form-control tabular-nums" required>
                        </div>

                        <div class="col-md-8">
                            <label class="form-label"><span id="subject_label">Judul / Perihal surat</span> <span class="text-danger">*</span></label>
                            <input type="text" name="subject" id="letter_subject" value="{{ old('subject', $defaultSubject) }}" class="form-control" required>
                        </div>
                        <div class="col-md-4 js-official-only">
                            <label class="form-label">Lampiran</label>
                            <input type="text" name="attachment_label" value="{{ old('attachment_label', '-') }}" class="form-control" placeholder="- atau 1 berkas">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Terkait siswa (auto-fill biodata)</label>
                            <select name="student_id" id="student_id" class="form-select js-select2" data-placeholder="Cari dan pilih siswa..." data-allow-clear="true">
                                <option value=""></option>
                                @foreach($students as $st)
                                    <option value="{{ $st->id }}"
                                            data-name="{{ $st->full_name }}"
                                            data-nis="{{ $st->nis }}"
                                            data-nisn="{{ $st->nisn ?? '-' }}"
                                            data-class="{{ $st->academicClass?->name ?? '-' }}"
                                            data-parent="{{ $st->parent_name ?? '-' }}"
                                            @selected((string) old('student_id', $selectedStudent?->id) === (string) $st->id)>
                                        {{ $st->nis }} — {{ $st->full_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label"><span id="recipient_label">Atas nama / tujuan surat</span> <span class="text-danger">*</span></label>
                            <input type="text" name="recipient_or_sender" id="recipient_or_sender" value="{{ old('recipient_or_sender', $selectedStudent?->full_name ?? '') }}" class="form-control" placeholder="Nama siswa, wali murid, atau instansi" required>
                        </div>

                        <div class="col-md-4 js-cert-only">
                            <label class="form-label">Tahun ajaran</label>
                            <input type="text" name="academic_year" id="academic_year" value="{{ old('academic_year', $school->active_academic_year) }}" class="form-control tabular-nums">
                        </div>
                        <div class="col-md-4 js-cert-only">
                            <label class="form-label">Semester</label>
                            <select name="semester" id="semester" class="form-select">
                                <option value="Ganjil" @selected(old('semester', $defaultSemester) === 'Ganjil')>Ganjil</option>
                                <option value="Genap" @selected(old('semester', $defaultSemester) === 'Genap')>Genap</option>
                            </select>
                        </div>
                        <div class="col-md-12 js-cert-only">
                            <label class="form-label">Keperluan surat</label>
                            <input type="text" name="purpose" id="purpose" value="{{ old('purpose', $defaultPurpose) }}" class="form-control" placeholder="Mis. pengajuan Beasiswa PIP / administrasi KIP / pendaftaran lomba">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card card-aplika">
                <div class="card-header"><h2 class="aplika-section-title">Isi &amp; lampiran berkas</h2></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Paragraf isi surat</label>
                        <textarea name="body_or_file" id="body_or_file" rows="8" class="form-control">{{ old('body_or_file', $defaultBody) }}</textarea>
                        <div class="form-text">Pada Surat Keterangan Siswa Aktif/Kelakuan Baik/Lulus, tabel biodata Kepsek &amp; siswa dirender otomatis di PDF—Anda cukup menyunting paragraf pernyataan &amp; penutup di atas.</div>
                    </div>

                    <div class="js-cc-wrap mb-3 d-none">
                        <label class="form-label">Daftar tembusan (satu per baris)</label>
                        <textarea name="cc_text" rows="3" class="form-control" placeholder="1. Arsip Tata Usaha {{ $school->name }}&#10;2. Yang bersangkutan">{{ old('cc_text', "1. Arsip Tata Usaha {$school->name}\n2. Yang bersangkutan") }}</textarea>
                    </div>

                    @if($canArchive)
                        <div>
                            <label class="form-label">Berkas scan / lampiran (opsional)</label>
                            <input type="file" name="attachment" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                            <div class="form-text">PDF/JPG/PNG, maks. 4 MB.</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card card-aplika mb-3">
                <div class="card-header"><h2 class="aplika-section-title">Pengaturan cetak PDF</h2></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Ukuran kertas</label>
                        <select name="paper_size" class="form-select">
                            <option value="A4" @selected(old('paper_size', 'A4') === 'A4')>A4 (210 &times; 297 mm)</option>
                            <option value="F4" @selected(old('paper_size') === 'F4')>F4 / Folio (215 &times; 330 mm)</option>
                        </select>
                    </div>

                    <div class="form-check mb-2 js-cert-only">
                        <input class="form-check-input" type="checkbox" name="show_photo_box" id="show_photo_box" value="1" @checked(old('show_photo_box'))>
                        <label class="form-check-label" for="show_photo_box">Tampilkan kotak Pas Foto 3&times;4</label>
                    </div>

                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="show_digital_signature" id="show_digital_signature" value="1" @checked(old('show_digital_signature', true))>
                        <label class="form-check-label" for="show_digital_signature">Tampilkan TTD &amp; stempel digital</label>
                        @unless($school->signature_path || $school->stamp_path)
                            <div class="form-text">Unggah file TTD/stempel di menu <strong>Profil Sekolah</strong>.</div>
                        @endunless
                    </div>

                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="show_qr" id="show_qr" value="1" @checked(old('show_qr'))>
                        <label class="form-check-label" for="show_qr">Sertakan QR Code verifikasi keaslian</label>
                    </div>

                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" name="show_cc" id="show_cc" value="1" @checked(old('show_cc'))>
                        <label class="form-check-label" for="show_cc">Tampilkan bagian Tembusan</label>
                    </div>
                </div>
            </div>

            @if($canCustomSignatory)
                <div class="card card-aplika mb-3">
                    <div class="card-header"><h2 class="aplika-section-title">Penandatangan</h2></div>
                    <div class="card-body">
                        <div class="mb-2">
                            <label class="form-label">Nama lengkap &amp; gelar</label>
                            <input type="text" name="signatory_name" value="{{ old('signatory_name', $school->signatory_name) }}" class="form-control form-control-sm">
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Jabatan</label>
                            <input type="text" name="signatory_title" value="{{ old('signatory_title', $school->signatory_title ?: 'Kepala Sekolah') }}" class="form-control form-control-sm">
                        </div>
                        <div class="mb-0">
                            <label class="form-label">NIP / NUPTK</label>
                            <input type="text" name="signatory_nip" value="{{ old('signatory_nip', $school->signatory_nip) }}" class="form-control form-control-sm tabular-nums" placeholder="Kosongkan jika tidak ada">
                        </div>
                    </div>
                </div>
            @endif

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-aplika-primary py-2">
                    <i class="bi bi-check2-circle me-1"></i> Simpan &amp; lihat surat
                </button>
                <button type="submit"
                        formaction="{{ route('school.letters.preview') }}"
                        formtarget="_blank"
                        formnovalidate
                        class="btn btn-aplika-secondary">
                    <i class="bi bi-eye me-1"></i> Pratinjau dokumen
                </button>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const templateSelect = document.getElementById('template_key');
    const layoutSelect = document.getElementById('layout_type');
    const subjectInput = document.getElementById('letter_subject');
    const recipientInput = document.getElementById('recipient_or_sender');
    const recipientLabel = document.getElementById('recipient_label');
    const subjectLabel = document.getElementById('subject_label');
    const purposeInput = document.getElementById('purpose');
    const yearInput = document.getElementById('academic_year');
    const semesterSelect = document.getElementById('semester');
    const bodyInput = document.getElementById('body_or_file');
    const ccCheckbox = document.getElementById('show_cc');
    const schoolName = @json($school->name);

    function syncLayoutFields() {
        const isCert = layoutSelect && layoutSelect.value === 'certificate';
        document.querySelectorAll('.js-cert-only').forEach(el => el.classList.toggle('d-none', !isCert));
        document.querySelectorAll('.js-official-only').forEach(el => el.classList.toggle('d-none', isCert));
        if (recipientLabel) {
            recipientLabel.textContent = isCert ? 'Atas nama (siswa / pegawai)' : 'Tujuan / Yth.';
        }
        if (subjectLabel) {
            subjectLabel.textContent = isCert ? 'Judul surat' : 'Perihal surat';
        }
    }

    function syncCc() {
        const show = ccCheckbox && ccCheckbox.checked;
        document.querySelectorAll('.js-cc-wrap').forEach(el => el.classList.toggle('d-none', !show));
    }

    function rebuildCertificateBody() {
        if (!templateSelect || !bodyInput) return;
        const key = templateSelect.value;
        const yr = yearInput?.value || @json($school->active_academic_year);
        const sem = semesterSelect?.value || 'Ganjil';
        const purp = (purposeInput?.value || '').trim();

        if (key === 'active_student') {
            bodyInput.value =
                `Adalah benar-benar tercatat sebagai peserta didik aktif pada ${schoolName} Tahun Ajaran ${yr} Semester ${sem} dan berkelakuan baik.\n\n` +
                (purp ? `Surat keterangan ini diterbitkan untuk keperluan ${purp}.\n\n` : '') +
                `Demikian surat keterangan ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.`;
        } else if (key === 'good_conduct') {
            bodyInput.value =
                `Adalah benar-benar peserta didik ${schoolName} Tahun Ajaran ${yr} Semester ${sem} yang selama mengikuti pendidikan senantiasa menunjukkan sikap sopan, tertib, mematuhi tata tertib sekolah, serta berkelakuan baik.\n\n` +
                (purp ? `Surat keterangan ini diterbitkan untuk keperluan ${purp}.\n\n` : '') +
                `Demikian surat keterangan ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.`;
        } else if (key === 'graduation') {
            bodyInput.value =
                `Berdasarkan hasil rapat dewan guru ${schoolName} Tahun Ajaran ${yr}, peserta didik tersebut di atas dinyatakan LULUS dari satuan pendidikan ${schoolName}.\n\n` +
                (purp ? `Surat keterangan ini diterbitkan untuk keperluan ${purp}.\n\n` : '') +
                `Demikian surat keterangan lulus ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.`;
        }
    }

    if (templateSelect) {
        templateSelect.addEventListener('change', function () {
            const opt = templateSelect.options[templateSelect.selectedIndex];
            if (!opt) return;
            if (opt.dataset.layout && layoutSelect) {
                layoutSelect.value = opt.dataset.layout;
            }
            if (opt.dataset.subject && subjectInput) {
                subjectInput.value = opt.dataset.subject;
            }
            if (opt.dataset.purpose !== undefined && purposeInput) {
                purposeInput.value = opt.dataset.purpose;
            }
            syncLayoutFields();
            rebuildCertificateBody();
        });
    }

    if (layoutSelect) layoutSelect.addEventListener('change', syncLayoutFields);
    if (ccCheckbox) ccCheckbox.addEventListener('change', syncCc);
    if (purposeInput) purposeInput.addEventListener('change', rebuildCertificateBody);
    if (yearInput) yearInput.addEventListener('change', rebuildCertificateBody);
    if (semesterSelect) semesterSelect.addEventListener('change', rebuildCertificateBody);

    const customSelect = document.getElementById('custom_template_select');
    if (customSelect) {
        customSelect.addEventListener('change', function () {
            if (!customSelect.value) return;
            const url = new URL(window.location.href);
            url.searchParams.set('custom_template_id', customSelect.value);
            window.location.href = url.toString();
        });
    }

    if (window.jQuery) {
        window.jQuery('#student_id').on('change', function () {
            const opt = this.options[this.selectedIndex];
            if (!opt || !opt.value) return;
            if (recipientInput && layoutSelect && layoutSelect.value === 'certificate') {
                recipientInput.value = opt.dataset.name || recipientInput.value;
            }
        });
    }

    syncLayoutFields();
    syncCc();
});
</script>
@endpush
