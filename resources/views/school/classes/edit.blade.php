@extends('layouts.app')

@section('title', 'Ubah Kelas')

@section('content')
<div class="aplika-action-row">
    <h1 class="aplika-page-title">{{ $class->name }}</h1>
    <a href="{{ route('school.classes.index') }}" class="btn btn-aplika-secondary">Kembali</a>
</div>

<div class="aplika-form-container">
    <form method="POST" action="{{ route('school.classes.update', $class) }}" class="card card-aplika">
        @csrf @method('PUT')
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label">Nama kelas</label>
                    <input type="text" name="name" value="{{ old('name', $class->name) }}" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Tingkat</label>
                    <input type="text" name="level" value="{{ old('level', $class->level) }}" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tahun ajaran</label>
                    <input type="text" name="academic_year" value="{{ old('academic_year', $class->academic_year) }}" class="form-control tabular-nums" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Angkatan</label>
                    <input type="text" name="cohort_year" value="{{ old('cohort_year', $class->cohort_year) }}" class="form-control tabular-nums">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Kategori / Jurusan</label>
                    <select name="class_category_id" class="form-select">
                        <option value="">Umum</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" @selected((string) old('class_category_id', $class->class_category_id) === (string) $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Kapasitas</label>
                    <input type="number" name="capacity" value="{{ old('capacity', $class->capacity) }}" min="1" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Wali kelas</label>
                    <select name="homeroom_teacher_id" class="form-select">
                        <option value="">-</option>
                        @foreach($teachers as $tch)
                            <option value="{{ $tch->id }}" @selected((string) old('homeroom_teacher_id', $class->homeroom_teacher_id) === (string) $tch->id)>{{ $tch->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                @if($units->isNotEmpty())
                    <div class="col-md-6">
                        <label class="form-label">Unit</label>
                        <select name="unit_id" class="form-select">
                            <option value="">Umum</option>
                            @foreach($units as $u)
                                <option value="{{ $u->id }}" @selected((string) old('unit_id', $class->unit_id) === (string) $u->id)>{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>
        </div>
        <div class="card-footer bg-transparent border-top d-flex justify-content-end px-4 py-3">
            <button type="submit" class="btn btn-aplika-primary">Simpan</button>
        </div>
    </form>
</div>
@endsection
