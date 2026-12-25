@extends('layouts.app')

@section('title', 'Tambah siswa')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle tabular-nums">
        Kuota terpakai: <strong>{{ $usage['students_used'] }} / {{ $usage['students_max'] ?? '∞' }}</strong> siswa aktif.
    </div>
    <a href="{{ route('school.students.index') }}" class="btn btn-aplika-secondary">Kembali ke daftar</a>
</div>

<div class="aplika-form-container">
    <div class="card card-aplika">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('school.students.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="border-bottom pb-4 mb-4">
                    <h2 class="aplika-section-title mb-3">Identitas siswa</h2>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">NIS <span class="text-danger">*</span></label>
                            <input type="text" name="nis" value="{{ old('nis') }}" class="form-control tabular-nums" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">NISN</label>
                            <input type="text" name="nisn" value="{{ old('nisn') }}" class="form-control tabular-nums">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-select" required>
                                <option value="active" @selected(old('status', 'active') === 'active')>Aktif</option>
                                <option value="graduated" @selected(old('status') === 'graduated')>Lulus</option>
                                <option value="moved" @selected(old('status') === 'moved')>Pindah</option>
                                <option value="inactive" @selected(old('status') === 'inactive')>Nonaktif</option>
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Nama lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" value="{{ old('full_name') }}" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Jenis kelamin <span class="text-danger">*</span></label>
                            <select name="gender" class="form-select" required>
                                <option value="L" @selected(old('gender') === 'L')>Laki-laki (L)</option>
                                <option value="P" @selected(old('gender') === 'P')>Perempuan (P)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tempat lahir</label>
                            <input type="text" name="birth_place" value="{{ old('birth_place') }}" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tanggal lahir</label>
                            <input type="date" name="birth_date" value="{{ old('birth_date') }}" class="form-control tabular-nums">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Kelas / rombel</label>
                            <select name="class_id" class="form-select js-select2" data-placeholder="Pilih rombel..." data-allow-clear="true">
                                <option value=""></option>
                                @foreach($classes as $class)
                                    <option value="{{ $class->id }}" @selected((string) old('class_id') === (string) $class->id)>
                                        {{ $class->name }} (TA {{ $class->academic_year }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <h2 class="aplika-section-title mb-3">Kontak orang tua / wali</h2>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nama orang tua / wali</label>
                            <input type="text" name="parent_name" value="{{ old('parent_name') }}" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">No. telepon / WhatsApp</label>
                            <input type="text" name="parent_phone" value="{{ old('parent_phone') }}" class="form-control tabular-nums">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Alamat tempat tinggal</label>
                            <textarea name="address" rows="2" class="form-control">{{ old('address') }}</textarea>
                        </div>
                        <div class="col-12 border-top pt-3 mt-3">
                            <label class="form-label">Pas foto 3×4 <span class="text-meta">(opsional)</span></label>
                            <input type="file" name="photo" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                            <div class="form-text">JPG/PNG/WebP maks. 2 MB. Otomatis dikompres dan disimpan privat untuk detail siswa, kartu ujian, dan surat.</div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('school.students.index') }}" class="btn btn-aplika-secondary">Batal</a>
                    <button type="submit" class="btn btn-aplika-primary">Simpan siswa</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
