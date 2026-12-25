@extends('layouts.app')

@section('title', 'Detail siswa')

@section('content')
@php
    $statusMap = [
        'active' => ['class' => 'status-active', 'label' => 'Aktif'],
        'graduated' => ['class' => 'status-neutral', 'label' => 'Lulus'],
        'moved' => ['class' => 'status-warning', 'label' => 'Pindah'],
        'inactive' => ['class' => 'status-danger', 'label' => 'Nonaktif'],
    ];
    $st = $statusMap[$student->status] ?? ['class' => 'status-neutral', 'label' => ucfirst($student->status)];

    $nameParts = preg_split('/\s+/', trim($student->full_name)) ?: [];
    $initials = strtoupper(
        mb_substr($nameParts[0] ?? 'S', 0, 1)
        .mb_substr($nameParts[1] ?? '', 0, 1)
    );

    $birthDateFormatted = $student->birth_date
        ? \App\Support\IndonesianFormat::date($student->birth_date)
        : null;
    $birthDisplay = trim(($student->birth_place ?? '').($birthDateFormatted ? ', '.$birthDateFormatted : ''), ', ');
    $phoneDigits = preg_replace('/\D+/', '', (string) ($student->parent_phone ?? ''));
    $waDigits = str_starts_with($phoneDigits, '0') ? '62'.substr($phoneDigits, 1) : $phoneDigits;
@endphp

<div class="aplika-action-row">
    <div class="aplika-page-subtitle tabular-nums">
        Ringkasan biodata dan kontak siswa.
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('school.students.index') }}" class="btn btn-aplika-secondary">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
        @if(auth()->user()->isSchoolAdmin())
            <a href="{{ route('school.letters.create', ['template' => 'active_student', 'student_id' => $student->id]) }}" class="btn btn-aplika-secondary">
                <i class="bi bi-envelope me-1"></i> Buat surat
            </a>
            <a href="{{ route('school.students.edit', $student) }}" class="btn btn-aplika-primary">
                <i class="bi bi-pencil-square me-1"></i> Ubah biodata
            </a>
        @endif
    </div>
</div>

<!-- Profile Header Card -->
<div class="card card-aplika mb-3">
    <div class="card-body p-4">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <div class="detail-avatar">
                    @if($student->photoUrl())
                        <img src="{{ $student->photoUrl() }}" alt="Foto {{ $student->full_name }}" class="detail-avatar-img">
                    @else
                        {{ $initials }}
                    @endif
                </div>
                <div class="min-w-0">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <h2 class="h5 fw-bold mb-0 text-truncate">{{ $student->full_name }}</h2>
                        <span class="status-pill {{ $st['class'] }}">
                            <span class="status-dot"></span>
                            <span>{{ $st['label'] }}</span>
                        </span>
                    </div>
                    <div class="text-meta-sm tabular-nums">
                        NIS <strong>{{ $student->nis }}</strong>
                        &middot; NISN <strong>{{ $student->nisn ?: '-' }}</strong>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-3 gap-md-4 pt-1 pt-md-0">
                <div>
                    <div class="detail-kv-label">Kelas / rombel</div>
                    <div class="detail-kv-value fw-semibold">{{ $student->academicClass?->name ?? 'Belum ada' }}</div>
                </div>
                <div>
                    <div class="detail-kv-label">Angkatan</div>
                    <div class="detail-kv-value fw-semibold tabular-nums">{{ $student->cohort_year ?: '-' }}</div>
                </div>
                @if($student->unit)
                    <div>
                        <div class="detail-kv-label">Unit</div>
                        <div class="detail-kv-value fw-semibold">{{ $student->unit->name }}</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Balanced Detail Grid -->
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card card-aplika h-100">
            <div class="card-header">
                <h3 class="aplika-section-title mb-0">Identitas siswa</h3>
            </div>
            <div class="card-body p-4">
                <div class="row g-4">
                    <div class="col-sm-6">
                        <div class="detail-kv-label">Jenis kelamin</div>
                        <div class="detail-kv-value">{{ $student->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="detail-kv-label">Tempat, tanggal lahir</div>
                        <div class="detail-kv-value">{{ $birthDisplay !== '' ? $birthDisplay : '-' }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="detail-kv-label">NIS / NISN</div>
                        <div class="detail-kv-value tabular-nums">{{ $student->nis }} / {{ $student->nisn ?: '-' }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="detail-kv-label">Nomor ujian</div>
                        <div class="detail-kv-value tabular-nums">{{ $student->exam_number ?: '-' }}</div>
                    </div>
                    <div class="col-12 border-top pt-3">
                        <div class="detail-kv-label">Alamat lengkap</div>
                        <div class="detail-kv-value">{{ $student->address ?: '-' }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card card-aplika h-100">
            <div class="card-header">
                <h3 class="aplika-section-title mb-0">Orang tua / wali &amp; akun</h3>
            </div>
            <div class="card-body p-4">
                <div class="d-flex flex-column gap-4">
                    <div>
                        <div class="detail-kv-label">Nama orang tua / wali</div>
                        <div class="detail-kv-value">{{ $student->parent_name ?: '-' }}</div>
                    </div>
                    <div>
                        <div class="detail-kv-label">Telepon / WhatsApp</div>
                        <div class="detail-kv-value d-flex flex-wrap align-items-center gap-2 tabular-nums">
                            <span>{{ $student->parent_phone ?: '-' }}</span>
                            @if($waDigits !== '')
                                <a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-aplika-secondary py-0 px-2">
                                    <i class="bi bi-whatsapp me-1"></i> Chat
                                </a>
                            @endif
                        </div>
                    </div>
                    <div class="border-top pt-3">
                        <div class="detail-kv-label">Akun portal siswa</div>
                        @if($student->user)
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <span class="detail-kv-value text-break">{{ $student->user->email }}</span>
                                <span class="status-pill {{ $student->user->is_active ? 'status-active' : 'status-neutral' }}">
                                    <span class="status-dot"></span>
                                    <span>{{ $student->user->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                </span>
                            </div>
                        @else
                            <div class="detail-kv-value text-muted">Belum memiliki akun portal</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
