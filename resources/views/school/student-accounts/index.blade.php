@extends('layouts.app')

@section('title', 'Akun siswa')

@section('content')
<div class="aplika-action-row">
    <div class="d-flex flex-wrap align-items-center gap-2 tabular-nums">
        <span class="plan-tag">
            Aktif {{ number_format($usage['student_accounts_used']) }} / {{ $usage['student_accounts_max'] ? number_format($usage['student_accounts_max']) : '∞' }}
        </span>
        <span class="text-meta-sm">Paket {{ $school->plan?->name }}</span>
    </div>
</div>

@if(session('generated_credentials'))
    <div class="card card-aplika mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h2 class="aplika-section-title">Kredensial baru</h2>
            <span class="status-pill status-warning"><span class="status-dot"></span><span>Simpan sebelum keluar</span></span>
        </div>
        <div class="table-responsive">
            <table class="table table-aplika">
                <thead><tr><th>NIS</th><th>Nama</th><th>Email</th><th>Kata sandi</th></tr></thead>
                <tbody>
                @foreach(session('generated_credentials') as $cred)
                    <tr>
                        <td class="tabular-nums">{{ $cred['nis'] }}</td>
                        <td>{{ $cred['name'] }}</td>
                        <td class="text-meta-sm">{{ $cred['email'] }}</td>
                        <td class="fw-semibold tabular-nums">{{ $cred['password'] }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

<div class="row g-3 mb-3">
    <div class="col-lg-5">
        <form method="GET" action="{{ route('school.student-accounts.index') }}" class="card card-aplika h-100">
            <div class="card-header"><h2 class="aplika-section-title">Filter siswa</h2></div>
            <div class="card-body">
                <div class="row g-2 align-items-end">
                    <div class="col-6 col-sm">
                        <label class="form-label">Kelas</label>
                        <select name="class_id" class="form-select form-select-sm">
                            <option value="">Semua</option>
                            @foreach($classes as $c)
                                <option value="{{ $c->id }}" @selected($classId === $c->id)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-sm">
                        <label class="form-label">Angkatan</label>
                        <select name="cohort_year" class="form-select form-select-sm">
                            <option value="">Semua</option>
                            @foreach($cohorts as $ch)
                                <option value="{{ $ch }}" @selected($cohortYear === $ch)>{{ $ch }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-8 col-sm">
                        <label class="form-label">Status</label>
                        <select name="account_state" class="form-select form-select-sm">
                            <option value="">Semua</option>
                            <option value="with_account" @selected($accountState === 'with_account')>Sudah punya</option>
                            <option value="without_account" @selected($accountState === 'without_account')>Belum punya</option>
                        </select>
                    </div>
                    <div class="col-4 col-sm-auto">
                        <button type="submit" class="btn btn-sm btn-aplika-secondary w-100">Terapkan</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <div class="col-lg-7">
        <form method="POST" action="{{ route('school.student-accounts.generate') }}" class="card card-aplika h-100">
            @csrf
            <div class="card-header"><h2 class="aplika-section-title">Buat akun massal</h2></div>
            <div class="card-body">
                <div class="row g-2 align-items-end">
                    <div class="col-6 col-sm">
                        <label class="form-label">Target</label>
                        <select name="scope" class="form-select form-select-sm" id="scopeSelect">
                            <option value="all">Semua belum</option>
                            <option value="class">Per kelas</option>
                            <option value="cohort">Per angkatan</option>
                        </select>
                    </div>
                    <div class="col-6 col-sm">
                        <label class="form-label">Kelas</label>
                        <select name="class_id" class="form-select form-select-sm">
                            <option value="">-</option>
                            @foreach($classes as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-sm">
                        <label class="form-label">Angkatan</label>
                        <select name="cohort_year" class="form-select form-select-sm">
                            <option value="">-</option>
                            @foreach($cohorts as $ch)
                                <option value="{{ $ch }}">{{ $ch }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-sm">
                        <label class="form-label">Sandi awal</label>
                        <input type="text" name="default_password" class="form-control form-control-sm" placeholder="Acak">
                    </div>
                    <div class="col-12 col-sm-auto">
                        <button type="submit" class="btn btn-sm btn-aplika-primary w-100">Buat akun</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card card-aplika">
    <div class="table-responsive d-none d-md-block">
        <table class="table table-aplika js-datatable">
            <thead>
            <tr>
                <th>NIS</th>
                <th>Nama</th>
                <th>Kelas</th>
                <th>Email login</th>
                <th>Status</th>
                <th class="text-end no-sort">Aksi</th>
            </tr>
            </thead>
            <tbody>
            @foreach($students as $st)
                <tr>
                    <td class="tabular-nums">{{ $st->nis }}</td>
                    <td class="fw-semibold">{{ $st->full_name }}</td>
                    <td>{{ $st->academicClass?->name ?? '-' }}</td>
                    <td class="text-meta-sm">{{ $st->user?->email ?? '-' }}</td>
                    <td>
                        @if(! $st->user)
                            <span class="status-pill status-neutral"><span class="status-dot"></span><span>Belum ada</span></span>
                        @elseif($st->user->is_active)
                            <span class="status-pill status-active"><span class="status-dot"></span><span>Aktif</span></span>
                        @else
                            <span class="status-pill status-danger"><span class="status-dot"></span><span>Nonaktif</span></span>
                        @endif
                    </td>
                    <td class="text-end text-nowrap">
                        @if(! $st->user)
                            <form method="POST" action="{{ route('school.student-accounts.generate') }}" class="d-inline">
                                @csrf
                                <input type="hidden" name="scope" value="selected">
                                <input type="hidden" name="student_ids[]" value="{{ $st->id }}">
                                <button type="submit" class="btn-ghost text-aplika-primary">Buat akun</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('school.student-accounts.reset-password', $st) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn-ghost">Reset sandi</button>
                            </form>
                            @if($st->user->bound_device_token)
                                <form method="POST" action="{{ route('school.student-accounts.reset-device', $st) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn-ghost text-warning" title="Terdaftar {{ $st->user->bound_device_at?->format('d M Y H:i') }}">Reset HP</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('school.student-accounts.toggle-active', $st) }}" class="d-inline">
                                @csrf @method('PATCH')
                                <button type="submit" class="btn-ghost {{ $st->user->is_active ? 'text-danger' : 'text-success' }}">
                                    {{ $st->user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="aplika-list-divider d-md-none">
        @foreach($students as $st)
            <div class="aplika-list-row">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                    <div class="min-w-0">
                        <div class="fw-semibold text-truncate">{{ $st->full_name }}</div>
                        <div class="text-meta tabular-nums">NIS {{ $st->nis }} &middot; {{ $st->academicClass?->name ?? '-' }}</div>
                        @if($st->user)
                            <div class="text-meta text-truncate">{{ $st->user->email }}</div>
                        @endif
                    </div>
                    @if(! $st->user)
                        <span class="status-pill status-neutral"><span class="status-dot"></span><span>Belum ada</span></span>
                    @elseif($st->user->is_active)
                        <span class="status-pill status-active"><span class="status-dot"></span><span>Aktif</span></span>
                    @else
                        <span class="status-pill status-danger"><span class="status-dot"></span><span>Nonaktif</span></span>
                    @endif
                </div>
                <div class="aplika-mobile-actions justify-content-end pt-1">
                    @if(! $st->user)
                        <form method="POST" action="{{ route('school.student-accounts.generate') }}">
                            @csrf
                            <input type="hidden" name="scope" value="selected">
                            <input type="hidden" name="student_ids[]" value="{{ $st->id }}">
                            <button type="submit" class="btn-ghost text-aplika-primary">Buat akun</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('school.student-accounts.reset-password', $st) }}">
                            @csrf
                            <button type="submit" class="btn-ghost">Reset sandi</button>
                        </form>
                        @if($st->user->bound_device_token)
                            <form method="POST" action="{{ route('school.student-accounts.reset-device', $st) }}">
                                @csrf
                                <button type="submit" class="btn-ghost text-warning">Reset HP</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('school.student-accounts.toggle-active', $st) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="btn-ghost {{ $st->user->is_active ? 'text-danger' : 'text-success' }}">
                                {{ $st->user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
