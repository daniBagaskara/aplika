@extends('layouts.app')

@section('title', 'Guru & staf')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Pendidik dan tenaga kependidikan aktif.</div>
    @if(auth()->user()->isSchoolAdmin())
        <a href="{{ route('school.teachers.create') }}" class="btn btn-aplika-primary">
            <i class="bi bi-plus-lg me-1"></i> Tambah guru
        </a>
    @endif
</div>

<div class="card card-aplika">
    @if($teachers->isEmpty())
        <div class="card-body text-center py-5">
            <div class="text-meta-sm mb-3">Belum ada data guru atau staf.</div>
            @if(auth()->user()->isSchoolAdmin())
                <a href="{{ route('school.teachers.create') }}" class="btn btn-aplika-primary">Tambah guru</a>
            @endif
        </div>
    @else
        <div class="table-responsive d-none d-md-block">
            <table class="table table-aplika js-datatable">
                <thead>
                <tr>
                    <th>Nama lengkap</th>
                    <th>NIP / NUPTK</th>
                    <th>Jabatan</th>
                    <th>Akun Login</th>
                    <th>Telepon</th>
                    <th>Status</th>
                    @if(auth()->user()->isSchoolAdmin())
                        <th class="text-end no-sort">Aksi</th>
                    @endif
                </tr>
                </thead>
                <tbody>
                @foreach($teachers as $teacher)
                    @php
                        $tParts = preg_split('/\s+/', trim($teacher->full_name)) ?: [];
                        $tInitials = strtoupper(mb_substr($tParts[0] ?? 'G', 0, 1).mb_substr($tParts[1] ?? '', 0, 1));
                    @endphp
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="table-avatar">
                                    @if($teacher->photoUrl())
                                        <img src="{{ $teacher->photoUrl() }}" alt="{{ $teacher->full_name }}" class="detail-avatar-img">
                                    @else
                                        {{ $tInitials }}
                                    @endif
                                </span>
                                <span class="fw-semibold">{{ $teacher->full_name }}</span>
                            </div>
                        </td>
                        <td class="tabular-nums text-nowrap">{{ $teacher->nip_or_nuptk ?? '-' }}</td>
                        <td><span class="plan-tag">{{ $teacher->position }}</span></td>
                        <td class="text-meta">
                            @if($teacher->user)
                                <span class="text-success fw-medium"><i class="bi bi-check-circle me-1"></i>{{ $teacher->user->email }}</span>
                            @else
                                <span class="text-muted">Belum ditautkan</span>
                            @endif
                        </td>
                        <td class="tabular-nums text-nowrap">{{ $teacher->phone ?? '-' }}</td>
                        <td class="text-nowrap">
                            <span class="status-pill {{ $teacher->status === 'active' ? 'status-active' : 'status-neutral' }}">
                                <span class="status-dot"></span><span>{{ $teacher->status === 'active' ? 'Aktif' : 'Nonaktif' }}</span>
                            </span>
                        </td>
                        @if(auth()->user()->isSchoolAdmin())
                            <td class="text-end text-nowrap">
                                <a href="{{ route('school.teachers.edit', $teacher) }}" class="btn-ghost">Ubah</a>
                                @if($teacher->user && $teacher->user->bound_device_token)
                                    <form method="POST" action="{{ route('school.teachers.reset-device', $teacher) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn-ghost text-warning">Reset HP</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('school.teachers.destroy', $teacher) }}"
                                      class="d-inline"
                                      onsubmit="return confirm('Hapus data {{ $teacher->full_name }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-ghost text-danger">Hapus</button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="aplika-list-divider d-md-none">
            @foreach($teachers as $teacher)
                @php
                    $tParts = preg_split('/\s+/', trim($teacher->full_name)) ?: [];
                    $tInitials = strtoupper(mb_substr($tParts[0] ?? 'G', 0, 1).mb_substr($tParts[1] ?? '', 0, 1));
                @endphp
                <div class="aplika-list-row">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <span class="table-avatar">
                                @if($teacher->photoUrl())
                                    <img src="{{ $teacher->photoUrl() }}" alt="{{ $teacher->full_name }}" class="detail-avatar-img">
                                @else
                                    {{ $tInitials }}
                                @endif
                            </span>
                            <div class="min-w-0">
                                <div class="fw-semibold text-truncate">{{ $teacher->full_name }}</div>
                                <div class="text-meta tabular-nums">{{ $teacher->nip_or_nuptk ?? 'Tanpa NIP/NUPTK' }}</div>
                            </div>
                        </div>
                        <span class="status-pill {{ $teacher->status === 'active' ? 'status-active' : 'status-neutral' }}">
                            <span class="status-dot"></span>
                            <span>{{ $teacher->status === 'active' ? 'Aktif' : 'Nonaktif' }}</span>
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-1">
                        <span class="plan-tag">{{ $teacher->position }}</span>
                        @if(auth()->user()->isSchoolAdmin())
                            <div class="aplika-mobile-actions">
                                <a href="{{ route('school.teachers.edit', $teacher) }}" class="btn-ghost">Ubah</a>
                                <form method="POST" action="{{ route('school.teachers.destroy', $teacher) }}" onsubmit="return confirm('Hapus data {{ $teacher->full_name }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-ghost text-danger">Hapus</button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
