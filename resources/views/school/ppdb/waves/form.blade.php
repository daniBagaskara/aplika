@extends('layouts.app')

@section('title', $wave ? 'Ubah gelombang PPDB' : 'Tambah gelombang PPDB')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Atur jadwal, jalur pendaftaran, dan kuota maksimal per gelombang.</div>
    <a href="{{ route('school.ppdb.waves.index') }}" class="btn btn-aplika-secondary">Kembali ke daftar</a>
</div>

<div class="aplika-form-container">
    <div class="card card-aplika">
        <div class="card-body p-4">
            <form method="POST" action="{{ $wave ? route('school.ppdb.waves.update', $wave) : route('school.ppdb.waves.store') }}">
                @csrf
                @if($wave) @method('PUT') @endif
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label">Nama gelombang <span class="text-danger">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $wave?->name) }}" class="form-control" placeholder="Gelombang 1 - Prestasi" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Jalur <span class="text-danger">*</span></label>
                        <input type="text" name="track" value="{{ old('track', $wave?->track ?? 'Reguler') }}" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Kuota maksimal <span class="text-danger">*</span></label>
                        <input type="number" min="1" name="quota" value="{{ old('quota', $wave?->quota ?? 50) }}" class="form-control tabular-nums" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tanggal mulai</label>
                        <input type="date" name="start_date" value="{{ old('start_date', $wave?->start_date?->format('Y-m-d')) }}" class="form-control tabular-nums">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tanggal berakhir</label>
                        <input type="date" name="end_date" value="{{ old('end_date', $wave?->end_date?->format('Y-m-d')) }}" class="form-control tabular-nums">
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" @checked(old('is_active', $wave?->is_active ?? true))>
                            <label class="form-check-label" for="is_active">Gelombang dibuka</label>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('school.ppdb.waves.index') }}" class="btn btn-aplika-secondary">Batal</a>
                    <button type="submit" class="btn btn-aplika-primary">Simpan gelombang</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
