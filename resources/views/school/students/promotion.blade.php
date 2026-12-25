@extends('layouts.app')

@section('title', 'Kenaikan kelas')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Pindahkan siswa ke rombel baru atau luluskan secara massal.</div>
    <a href="{{ route('school.students.index') }}" class="btn btn-aplika-secondary">Kembali</a>
</div>

<div class="card card-aplika mb-3">
    <div class="card-body card-body-compact">
        <form method="GET" action="{{ route('school.students.promotion.form') }}" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label">Rombel asal</label>
                <select name="source_class_id" class="form-select form-select-sm js-select2" data-placeholder="Semua rombel..." data-allow-clear="true">
                    <option value=""></option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}" @selected((int) $sourceClassId === $class->id)>
                            {{ $class->name }} (TA {{ $class->academic_year }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-sm btn-aplika-secondary">Tampilkan</button>
            </div>
        </form>
    </div>
</div>

<div class="card card-aplika">
    <form method="POST" action="{{ route('school.students.promotion.process') }}">
        @csrf
        <div class="card-body border-bottom">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Tindakan <span class="text-danger">*</span></label>
                    <select name="action" class="form-select" required>
                        <option value="move_class">Pindahkan ke rombel tujuan</option>
                        <option value="graduate">Luluskan siswa terpilih</option>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label">Rombel tujuan</label>
                    <select name="target_class_id" class="form-select js-select2" data-placeholder="Pilih rombel tujuan..." data-allow-clear="true">
                        <option value=""></option>
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}">{{ $class->name }} (TA {{ $class->academic_year }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex justify-content-md-end">
                    <button type="submit" class="btn btn-aplika-primary w-100">Proses terpilih</button>
                </div>
            </div>
        </div>

        @if($students->isEmpty())
            <div class="card-body text-center py-5 text-meta-sm">Tidak ada siswa aktif pada rombel ini.</div>
        @else
            <div class="table-responsive">
                <table class="table table-aplika table-responsive-cards">
                    <thead>
                    <tr>
                        <th style="width: 44px;">
                            <input type="checkbox" class="form-check-input" id="selectAllStudents" aria-label="Pilih semua siswa">
                        </th>
                        <th>NIS</th>
                        <th>Nama lengkap</th>
                        <th>Rombel saat ini</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($students as $student)
                        <tr>
                            <td data-label="Pilih">
                                <input type="checkbox" name="student_ids[]" value="{{ $student->id }}" class="form-check-input js-student-checkbox">
                            </td>
                            <td class="tabular-nums" data-label="NIS">{{ $student->nis }}</td>
                            <td class="fw-medium card-cell-title">{{ $student->full_name }}</td>
                            <td data-label="Rombel">{{ $student->academicClass?->name ?? 'Belum ada' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const checkAll = document.getElementById('selectAllStudents');
    if (checkAll) {
        checkAll.addEventListener('change', function () {
            document.querySelectorAll('.js-student-checkbox').forEach(function (cb) {
                cb.checked = checkAll.checked;
            });
        });
    }
});
</script>
@endpush
