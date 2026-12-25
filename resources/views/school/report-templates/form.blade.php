@extends('layouts.app')

@section('title', $template ? 'Ubah Template Raport' : 'Template Raport Baru')

@section('content')
<div class="aplika-action-row">
    <h1 class="aplika-page-title">{{ $template ? 'Ubah template' : 'Template baru' }}</h1>
    <a href="{{ route('school.report-templates.index') }}" class="btn btn-aplika-secondary">Kembali</a>
</div>

<div class="aplika-form-container">
    <form method="POST" action="{{ $template ? route('school.report-templates.update', $template) : route('school.report-templates.store') }}" class="card card-aplika">
        @csrf
        @if($template) @method('PUT') @endif
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Kode</label>
                    <input type="text" name="code" value="{{ old('code', $template?->code) }}" class="form-control" placeholder="RPT-MDK" required>
                </div>
                <div class="col-md-8">
                    <label class="form-label">Nama template</label>
                    <input type="text" name="name" value="{{ old('name', $template?->name) }}" class="form-control" placeholder="Raport Kurikulum Merdeka" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Kurikulum</label>
                    <select name="curriculum" class="form-select" required>
                        @foreach($curriculumOptions as $val => $lbl)
                            <option value="{{ $val }}" @selected(old('curriculum', $template?->curriculum ?? 'merdeka') === $val)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Ukuran kertas</label>
                    <select name="paper_size" class="form-select" required>
                        <option value="A4" @selected(old('paper_size', $template?->paper_size ?? 'A4') === 'A4')>A4</option>
                        <option value="F4" @selected(old('paper_size', $template?->paper_size) === 'F4')>F4</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Gaya tampilan</label>
                    <select name="layout_style" class="form-select" required>
                        <option value="modern" @selected(old('layout_style', $template?->layout_style ?? 'modern') === 'modern')>Modern</option>
                        <option value="classic" @selected(old('layout_style', $template?->layout_style) === 'classic')>Klasik</option>
                        <option value="minimal" @selected(old('layout_style', $template?->layout_style) === 'minimal')>Minimal</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Bobot Tugas (%)</label>
                    <input type="number" min="0" max="100" name="weight_assignment" value="{{ old('weight_assignment', $template?->weight_assignment ?? 30) }}" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Bobot UTS (%)</label>
                    <input type="number" min="0" max="100" name="weight_midterm" value="{{ old('weight_midterm', $template?->weight_midterm ?? 30) }}" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Bobot UAS (%)</label>
                    <input type="number" min="0" max="100" name="weight_final" value="{{ old('weight_final', $template?->weight_final ?? 40) }}" class="form-control" required>
                </div>

                <div class="col-12">
                    <label class="form-label">Judul header raport</label>
                    <input type="text" name="header_text" value="{{ old('header_text', $template?->header_text ?? 'LAPORAN HASIL BELAJAR') }}" class="form-control">
                </div>
                <div class="col-12">
                    <label class="form-label">Catatan kaki</label>
                    <textarea name="footer_text" rows="2" class="form-control">{{ old('footer_text', $template?->footer_text) }}</textarea>
                </div>

                <div class="col-12">
                    <label class="form-label d-block">Komponen yang ditampilkan</label>
                    <div class="d-flex flex-wrap gap-3">
                        <label class="form-check-label"><input type="checkbox" name="show_school_logo" value="1" class="form-check-input me-1" @checked(old('show_school_logo', $template?->show_school_logo ?? true))>Logo sekolah</label>
                        <label class="form-check-label"><input type="checkbox" name="show_ranking" value="1" class="form-check-input me-1" @checked(old('show_ranking', $template?->show_ranking ?? false))>Peringkat kelas</label>
                        <label class="form-check-label"><input type="checkbox" name="show_attendance" value="1" class="form-check-input me-1" @checked(old('show_attendance', $template?->show_attendance ?? true))>Rekap absensi</label>
                        <label class="form-check-label"><input type="checkbox" name="show_extracurricular" value="1" class="form-check-input me-1" @checked(old('show_extracurricular', $template?->show_extracurricular ?? true))>Ekstrakurikuler</label>
                        <label class="form-check-label"><input type="checkbox" name="show_notes" value="1" class="form-check-input me-1" @checked(old('show_notes', $template?->show_notes ?? true))>Catatan wali kelas</label>
                        <label class="form-check-label"><input type="checkbox" name="is_default" value="1" class="form-check-input me-1" @checked(old('is_default', $template?->is_default ?? false))>Jadikan default</label>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-footer bg-transparent border-top d-flex justify-content-end px-4 py-3">
            <button type="submit" class="btn btn-aplika-primary">Simpan template</button>
        </div>
    </form>
</div>
@endsection
