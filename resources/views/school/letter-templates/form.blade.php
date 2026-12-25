@extends('layouts.app')

@section('title', $template ? 'Ubah template surat' : 'Tambah template surat')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Gunakan variabel otomatis agar isi surat terisi sesuai data sekolah dan siswa.</div>
    <a href="{{ route('school.letter-templates.index') }}" class="btn btn-aplika-secondary">Kembali ke daftar</a>
</div>

<div class="aplika-form-container">
    <div class="card card-aplika">
        <div class="card-body p-4">
            <form method="POST" action="{{ $template ? route('school.letter-templates.update', $template) : route('school.letter-templates.store') }}">
                @csrf
                @if($template) @method('PUT') @endif
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label">Kode template <span class="text-danger">*</span></label>
                        <input type="text" name="code" value="{{ old('code', $template?->code) }}" class="form-control tabular-nums" placeholder="TPL-BEASISWA" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Nama template <span class="text-danger">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $template?->name) }}" class="form-control" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">Perihal / judul default <span class="text-danger">*</span></label>
                        <input type="text" name="default_subject" value="{{ old('default_subject', $template?->default_subject) }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Layout naskah <span class="text-danger">*</span></label>
                        <select name="layout_type" class="form-select" required>
                            <option value="certificate" @selected(old('layout_type', $template?->layout_type ?? 'official') === 'certificate')>Keterangan / Tugas</option>
                            <option value="official" @selected(old('layout_type', $template?->layout_type ?? 'official') === 'official')>Dinas / Undangan</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" @checked(old('is_active', $template?->is_active ?? true))>
                            <label class="form-check-label" for="is_active">Aktif digunakan</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Susunan isi template <span class="text-danger">*</span></label>
                        <textarea name="body_template" rows="9" class="form-control" required>{{ old('body_template', $template?->body_template) }}</textarea>
                        <div class="form-text">
                            Variabel tersedia: <code>{school_name}</code>, <code>{academic_year}</code>, <code>{student_name}</code>, <code>{student_nis}</code>, <code>{student_class}</code>, <code>{parent_name}</code>, <code>{recipient}</code>, <code>{date}</code>, <code>{signatory_name}</code>, <code>{signatory_title}</code>.
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('school.letter-templates.index') }}" class="btn btn-aplika-secondary">Batal</a>
                    <button type="submit" class="btn btn-aplika-primary">Simpan template</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
