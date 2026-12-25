@extends('layouts.app')

@section('title', 'PPDB mandiri')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Calon pendaftar, seleksi, dan konversi ke siswa aktif.</div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('ppdb.public.form', $school->ppdb_token) }}" target="_blank" class="btn btn-aplika-secondary">
            <i class="bi bi-box-arrow-up-right me-1"></i> Formulir publik
        </a>
        <a href="{{ route('ppdb.public.status', $school->ppdb_token) }}" target="_blank" class="btn btn-aplika-secondary">
            <i class="bi bi-search me-1"></i> Cek status publik
        </a>
        @if($school->hasFeature('ppdb_multi_wave_stats'))
            <a href="{{ route('school.ppdb.waves.index') }}" class="btn btn-aplika-secondary">
                <i class="bi bi-bar-chart me-1"></i> Gelombang
            </a>
        @endif
        @if(auth()->user()->isSchoolAdmin())
            <a href="{{ route('school.ppdb.create') }}" class="btn btn-aplika-primary">
                <i class="bi bi-plus-lg me-1"></i> Tambah pendaftar
            </a>
        @endif
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-people"></i><span>Total pendaftar</span></div>
                <div class="kpi-value">{{ number_format($summary['total']) }}</div>
                <div class="kpi-meta tabular-nums">TA {{ $school->active_academic_year }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-hourglass-split"></i><span>Menunggu seleksi</span></div>
                <div class="kpi-value">{{ number_format($summary['pending']) }}</div>
                <div class="kpi-meta">Perlu keputusan admin</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-check2-circle"></i><span>Diterima</span></div>
                <div class="kpi-value">{{ number_format($summary['accepted']) }}</div>
                <div class="kpi-meta">Siap menjadi siswa</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-mortarboard"></i><span>Jadi siswa</span></div>
                <div class="kpi-value">{{ number_format($summary['converted']) }}</div>
                <div class="kpi-meta">Tercatat di data induk</div>
            </div>
        </div>
    </div>
</div>

<div class="card card-aplika mb-3">
    <div class="card-body card-body-compact">
        <form method="GET" action="{{ route('school.ppdb.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Status penerimaan</label>
                <select name="admission_status" class="form-select form-select-sm">
                    <option value="">Semua status</option>
                    <option value="pending" @selected(request('admission_status') === 'pending')>Menunggu seleksi</option>
                    <option value="accepted" @selected(request('admission_status') === 'accepted')>Diterima</option>
                    <option value="rejected" @selected(request('admission_status') === 'rejected')>Ditolak</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-aplika-primary">Terapkan</button>
                <a href="{{ route('school.ppdb.index') }}" class="btn btn-sm btn-aplika-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card card-aplika">
    @if($applicants->isEmpty())
        <div class="card-body text-center py-5">
            <div class="text-meta-sm mb-3">Belum ada pendaftar PPDB untuk filter ini.</div>
            @if(auth()->user()->isSchoolAdmin())
                <a href="{{ route('school.ppdb.create') }}" class="btn btn-aplika-primary">Tambah pendaftar</a>
            @endif
        </div>
    @else
        <div class="table-responsive d-none d-md-block">
            <table class="table table-aplika js-datatable">
                <thead>
                <tr>
                    <th>Kode daftar</th>
                    <th>Calon siswa</th>
                    <th>Orang tua / HP</th>
                    @if($canVerification)
                        <th>Berkas &amp; biaya</th>
                    @endif
                    <th>Status</th>
                    <th class="text-end no-sort">Aksi</th>
                </tr>
                </thead>
                <tbody>
                @foreach($applicants as $applicant)
                    <tr>
                        <td class="tabular-nums text-nowrap">
                            <div class="fw-semibold">{{ $applicant->registration_code }}</div>
                            <div class="text-meta">{{ $applicant->created_at->format('d M Y') }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $applicant->full_name }}</div>
                            <div class="text-meta">
                                {{ $applicant->gender === 'L' ? 'Laki-laki' : 'Perempuan' }} &middot; {{ $applicant->wave_or_track }}
                            </div>
                        </td>
                        <td>
                            <div>{{ $applicant->parent_name }}</div>
                            <div class="text-meta tabular-nums">{{ $applicant->parent_phone }}</div>
                        </td>
                        @if($canVerification)
                            <td class="text-nowrap text-meta">
                                <div>Berkas: <strong class="text-dark">{{ $applicant->documentLabel() }}</strong></div>
                                <div>Biaya: <strong class="text-dark">{{ $applicant->paymentLabel() }}</strong></div>
                            </td>
                        @endif
                        <td class="text-nowrap">
                            <span class="status-pill {{ $applicant->admissionBadgeClass() }}">
                                <span class="status-dot"></span>
                                <span>{{ $applicant->admissionLabel() }}</span>
                            </span>
                            @if($applicant->converted_student_id)
                                <div class="text-meta text-aplika-active mt-1">Sudah jadi siswa</div>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('school.ppdb.show', $applicant) }}" class="btn-ghost">Detail</a>
                            @if(auth()->user()->isSchoolAdmin())
                                <a href="{{ route('school.ppdb.edit', $applicant) }}" class="btn-ghost">Ubah</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="aplika-list-divider d-md-none">
            @foreach($applicants as $applicant)
                <div class="aplika-list-row">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <div class="min-w-0">
                            <div class="fw-semibold text-truncate">{{ $applicant->full_name }}</div>
                            <div class="text-meta tabular-nums">{{ $applicant->registration_code }}</div>
                        </div>
                        <span class="status-pill {{ $applicant->admissionBadgeClass() }}">
                            <span class="status-dot"></span>
                            <span>{{ $applicant->admissionLabel() }}</span>
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-1">
                        <span class="text-meta-sm">{{ $applicant->parent_name }}</span>
                        <div class="aplika-mobile-actions">
                            <a href="{{ route('school.ppdb.show', $applicant) }}" class="btn-ghost">Detail</a>
                            @if(auth()->user()->isSchoolAdmin())
                                <a href="{{ route('school.ppdb.edit', $applicant) }}" class="btn-ghost">Ubah</a>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
