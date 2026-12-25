@extends('layouts.app')

@section('title', 'Terbitkan tagihan siswa')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Terbitkan tagihan SPP/iuran ke seluruh siswa aktif, satu rombel, atau siswa tertentu.</div>
    <a href="{{ route('school.finance.index') }}" class="btn btn-aplika-secondary">Kembali ke keuangan</a>
</div>

<div class="aplika-form-container">
    <div class="card card-aplika">
        <div class="card-body p-4">
            @if($feeTypes->isEmpty())
                <div class="text-center py-4">
                    <div class="text-muted mb-3">Buat minimal satu jenis tagihan terlebih dahulu sebelum menerbitkan tagihan.</div>
                    <a href="{{ route('school.finance.fee-types.create') }}" class="btn btn-aplika-primary">Tambah jenis tagihan</a>
                </div>
            @else
                <form method="POST" action="{{ route('school.finance.bills.store') }}">
                    @csrf
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label">Jenis tagihan <span class="text-danger">*</span></label>
                            <select name="fee_type_id" class="form-select" required>
                                @foreach($feeTypes as $ft)
                                    <option value="{{ $ft->id }}" @selected((int) old('fee_type_id') === $ft->id)>
                                        {{ $ft->name }} (Rp {{ number_format((float) $ft->default_amount, 0, ',', '.') }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Bulan <span class="text-danger">*</span></label>
                            <input type="number" min="1" max="12" name="period_month" value="{{ old('period_month', now()->month) }}" class="form-control tabular-nums" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Tahun <span class="text-danger">*</span></label>
                            <input type="number" min="2020" max="2100" name="period_year" value="{{ old('period_year', now()->year) }}" class="form-control tabular-nums" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Target penerima <span class="text-danger">*</span></label>
                            <select name="target_mode" id="target_mode" class="form-select" required>
                                <option value="all" @selected(old('target_mode', 'all') === 'all')>Semua siswa aktif</option>
                                <option value="class" @selected(old('target_mode') === 'class')>Per rombel / kelas</option>
                                <option value="student" @selected(old('target_mode') === 'student')>Satu siswa tertentu</option>
                            </select>
                        </div>

                        <div class="col-md-4" id="class_wrap">
                            <label class="form-label">Pilih rombel</label>
                            <select name="class_id" class="form-select js-select2" data-placeholder="Pilih rombel..." data-allow-clear="true">
                                <option value=""></option>
                                @foreach($classes as $cls)
                                    <option value="{{ $cls->id }}" @selected((string) old('class_id') === (string) $cls->id)>{{ $cls->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4" id="student_wrap">
                            <label class="form-label">Pilih siswa</label>
                            <select name="student_id" class="form-select js-select2" data-placeholder="Pilih siswa..." data-allow-clear="true">
                                <option value=""></option>
                                @foreach($students as $st)
                                    <option value="{{ $st->id }}" @selected((string) old('student_id') === (string) $st->id)>
                                        {{ $st->nis }} — {{ $st->full_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Nominal khusus (opsional)</label>
                            <input type="number" step="0.01" min="0" name="custom_amount" value="{{ old('custom_amount') }}" class="form-control tabular-nums" placeholder="Kosongkan untuk mengikuti nominal standar">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tanggal jatuh tempo (opsional)</label>
                            <input type="date" name="due_date" value="{{ old('due_date', now()->endOfMonth()->format('Y-m-d')) }}" class="form-control tabular-nums">
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('school.finance.index') }}" class="btn btn-aplika-secondary">Batal</a>
                        <button type="submit" class="btn btn-aplika-primary">Terbitkan tagihan</button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const mode = document.getElementById('target_mode');
    const classWrap = document.getElementById('class_wrap');
    const studentWrap = document.getElementById('student_wrap');

    function syncVisibility() {
        if (!mode) return;
        const val = mode.value;
        if (classWrap) classWrap.style.display = val === 'class' ? 'block' : 'none';
        if (studentWrap) studentWrap.style.display = val === 'student' ? 'block' : 'none';
    }

    if (mode) {
        mode.addEventListener('change', syncVisibility);
        syncVisibility();
    }
});
</script>
@endpush
