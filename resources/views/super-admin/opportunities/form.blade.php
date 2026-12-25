@extends('layouts.app')

@section('title', $opportunity ? 'Ubah Info Pusat' : 'Tambah Info Pusat')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Informasi lomba atau beasiswa untuk seluruh sekolah.</div>
    <a href="{{ route('super-admin.opportunities.index') }}" class="btn btn-aplika-secondary">Kembali</a>
</div>

<div class="aplika-form-container">
    <form method="POST" enctype="multipart/form-data" action="{{ $opportunity ? route('super-admin.opportunities.update', $opportunity) : route('super-admin.opportunities.store') }}" class="card card-aplika">
        @csrf
        @if($opportunity) @method('PUT') @endif
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Jenis</label>
                    <select name="type" class="form-select" required>
                        <option value="competition" @selected(old('type', $opportunity?->type) === 'competition')>Lomba</option>
                        <option value="scholarship" @selected(old('type', $opportunity?->type) === 'scholarship')>Beasiswa</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Tingkat</label>
                    <select name="level" class="form-select" required>
                        @foreach(['sekolah', 'kota', 'provinsi', 'nasional', 'internasional'] as $lvl)
                            <option value="{{ $lvl }}" @selected(old('level', $opportunity?->level ?? 'nasional') === $lvl)>{{ ucfirst($lvl) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select" required>
                        <option value="published" @selected(old('status', $opportunity?->status ?? 'published') === 'published')>Aktif</option>
                        <option value="draft" @selected(old('status', $opportunity?->status) === 'draft')>Draft</option>
                        <option value="closed" @selected(old('status', $opportunity?->status) === 'closed')>Ditutup</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Judul</label>
                    <input type="text" name="title" value="{{ old('title', $opportunity?->title) }}" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Penyelenggara</label>
                    <input type="text" name="organizer" value="{{ old('organizer', $opportunity?->organizer) }}" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Target jenjang / angkatan</label>
                    <input type="text" name="target_levels" value="{{ old('target_levels', $opportunity?->target_levels) }}" class="form-control" placeholder="SMP/SMA">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Deadline</label>
                    <input type="date" name="deadline_date" value="{{ old('deadline_date', $opportunity?->deadline_date?->toDateString()) }}" class="form-control">
                </div>
                <div class="col-md-8">
                    <label class="form-label">Link pendaftaran</label>
                    <input type="url" name="registration_url" value="{{ old('registration_url', $opportunity?->registration_url) }}" class="form-control" placeholder="https://...">
                </div>
                <div class="col-12">
                    <label class="form-label">Ringkasan</label>
                    <textarea name="summary" rows="3" class="form-control">{{ old('summary', $opportunity?->summary) }}</textarea>
                </div>
                <div class="col-12">
                    <label class="form-label">Poster (opsional)</label>
                    <input type="file" name="poster" class="form-control" accept="image/*">
                </div>
            </div>
        </div>
        <div class="card-footer bg-transparent border-top d-flex justify-content-end gap-2 px-4 py-3">
            <button type="submit" class="btn btn-aplika-primary">Simpan info</button>
        </div>
    </form>
</div>
@endsection
