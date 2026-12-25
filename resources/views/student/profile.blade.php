@extends('layouts.student')

@section('title', 'Profil')

@section('content')
<div class="row g-3 aplika-form-container">
    <div class="col-md-6">
        <div class="card card-aplika h-100">
            <div class="card-header">Biodata</div>
            <div class="card-body">
                @php
                    $sParts = preg_split('/\s+/', trim($student->full_name)) ?: [];
                    $sInitials = strtoupper(mb_substr($sParts[0] ?? 'S', 0, 1).mb_substr($sParts[1] ?? '', 0, 1));
                @endphp
                <div class="d-flex align-items-center gap-3 pb-3 mb-3 border-bottom">
                    <div class="detail-avatar">
                        @if($student->portalPhotoUrl())
                            <img src="{{ $student->portalPhotoUrl() }}" alt="Foto {{ $student->full_name }}" class="detail-avatar-img">
                        @else
                            {{ $sInitials }}
                        @endif
                    </div>
                    <div class="min-w-0">
                        <div class="fw-semibold text-truncate">{{ $student->full_name }}</div>
                        <div class="text-meta tabular-nums">NIS {{ $student->nis }}</div>
                    </div>
                </div>
                <div class="mb-2"><div class="text-muted small">NIS / NISN</div><div class="tabular-nums">{{ $student->nis }} / {{ $student->nisn ?? '-' }}</div></div>
                <div class="mb-2"><div class="text-muted small">Kelas</div><div>{{ $student->academicClass?->name ?? '-' }}</div></div>
                <div class="mb-2"><div class="text-muted small">Angkatan</div><div class="tabular-nums">{{ $student->cohort_year ?? '-' }}</div></div>
                <div class="mb-0"><div class="text-muted small">Email login</div><div>{{ auth()->user()->email }}</div></div>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <form method="POST" action="{{ route('student.profile.password') }}" class="card card-aplika h-100">
            @csrf @method('PUT')
            <div class="card-header">Ganti Kata Sandi</div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Kata sandi saat ini</label>
                    <input type="password" name="current_password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Kata sandi baru</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Konfirmasi kata sandi baru</label>
                    <input type="password" name="password_confirmation" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-aplika-primary w-100">Perbarui</button>
            </div>
        </form>
    </div>
</div>
@endsection
