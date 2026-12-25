@extends('layouts.app')

@section('title', 'Impor data siswa')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle tabular-nums">
        Kuota siswa aktif saat ini: <strong>{{ $usage['students_used'] }} / {{ $usage['students_max'] ?? '∞' }}</strong>.
    </div>
    <a href="{{ route('school.students.index') }}" class="btn btn-aplika-secondary">Kembali ke daftar siswa</a>
</div>

<div class="aplika-form-container">
    <div class="card card-aplika mb-3">
        <div class="card-body p-4">
            <h2 class="aplika-section-title mb-2">1. Unduh template berkas</h2>
            <p class="text-meta-sm mb-3">
                Kolom: <code>nis</code>, <code>nisn</code>, <code>full_name</code>, <code>gender</code> (L/P), <code>class_name</code>, <code>birth_place</code>, <code>birth_date</code> (YYYY-MM-DD), <code>parent_name</code>, <code>parent_phone</code>, <code>address</code>, <code>status</code>.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('school.students.import.template', ['format' => 'xlsx']) }}" class="btn btn-aplika-secondary">
                    <i class="bi bi-file-earmark-excel me-1"></i> Unduh template Excel (.xlsx)
                </a>
                <a href="{{ route('school.students.import.template', ['format' => 'csv']) }}" class="btn btn-aplika-secondary">
                    <i class="bi bi-filetype-csv me-1"></i> Unduh template CSV (.csv)
                </a>
            </div>
        </div>
    </div>

    <div class="card card-aplika">
        <div class="card-body p-4">
            <h2 class="aplika-section-title mb-3">2. Unggah berkas Excel / CSV</h2>
            <form method="POST" action="{{ route('school.students.import') }}" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Pilih berkas (.xlsx atau .csv) <span class="text-danger">*</span></label>
                    <input type="file" name="file" class="form-control" accept=".xlsx,.csv" required>
                    <div class="form-text">Jika NIS sudah ada di sekolah ini, data siswa tersebut akan diperbarui otomatis.</div>
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <button type="submit" class="btn btn-aplika-primary">Mulai impor siswa</button>
                </div>
            </form>

            @if(session('import_errors') && count(session('import_errors')) > 0)
                <div class="mt-4 pt-3 border-top">
                    <div class="fw-semibold text-danger mb-2">Catatan baris yang dilewati:</div>
                    <ul class="small text-muted mb-0">
                        @foreach(session('import_errors') as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
