@extends('layouts.app')

@section('title', 'Sekolah')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Daftar sekolah, paket aktif, dan masa berlaku langganan.</div>
    <a href="{{ route('super-admin.schools.create') }}" class="btn btn-aplika-primary">
        <i class="bi bi-plus-lg me-1"></i> Tambah sekolah
    </a>
</div>

<div class="card card-aplika mb-3">
    <div class="card-body card-body-compact">
        <form method="GET" action="{{ route('super-admin.schools.index') }}" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label">Cari sekolah</label>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Nama sekolah, NPSN, atau email...">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label">Paket</label>
                <select name="plan_id" class="form-select form-select-sm">
                    <option value="">Semua paket</option>
                    @foreach($plans as $plan)
                        <option value="{{ $plan->id }}" @selected((string) request('plan_id') === (string) $plan->id)>
                            {{ $plan->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua status</option>
                    @foreach(\App\Enums\SchoolStatus::cases() as $st)
                        <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-aplika-primary w-100">Terapkan</button>
                <a href="{{ route('super-admin.schools.index') }}" class="btn btn-sm btn-aplika-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card card-aplika">
    @if($schools->isEmpty())
        <div class="card-body text-center py-5">
            <div class="text-meta-sm mb-3">Belum ada sekolah untuk filter ini.</div>
            <a href="{{ route('super-admin.schools.create') }}" class="btn btn-aplika-primary">Tambah sekolah</a>
        </div>
    @else
        <div class="table-responsive d-none d-md-block">
            <table class="table table-aplika">
                <thead>
                <tr>
                    <th class="col-w-identity">Sekolah</th>
                    <th>TA</th>
                    <th>Paket</th>
                    <th>Siswa</th>
                    <th>Akun</th>
                    <th>Status</th>
                    <th>Berakhir</th>
                    <th class="text-end">Aksi</th>
                </tr>
                </thead>
                <tbody>
                @foreach($schools as $school)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $school->name }}</div>
                            <div class="text-meta tabular-nums text-nowrap">
                                NPSN {{ $school->npsn_or_code }}{{ $school->email ? ' · '.$school->email : '' }}
                            </div>
                        </td>
                        <td class="tabular-nums text-nowrap">{{ $school->active_academic_year }}</td>
                        <td><span class="plan-tag">{{ $school->plan?->name ?? '-' }}</span></td>
                        <td class="tabular-nums text-nowrap">
                            <span class="fw-medium">{{ $school->active_students_count }}</span>
                            <span class="text-muted">/ {{ $school->plan?->max_students ?? '∞' }}</span>
                        </td>
                        <td class="tabular-nums text-nowrap">
                            <span class="fw-medium">{{ $school->users_count }}</span>
                            <span class="text-muted">/ {{ $school->plan?->max_users ?? '∞' }}</span>
                        </td>
                        <td class="text-nowrap">
                            <span class="status-pill {{ $school->status->badgeClass() }}">
                                <span class="status-dot"></span>
                                <span>{{ $school->status->label() }}</span>
                            </span>
                        </td>
                        <td class="tabular-nums text-nowrap">{{ $school->effectiveExpiresAt()?->format('d M Y') ?? '-' }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('super-admin.schools.show', $school) }}" class="btn-ghost">Detail</a>
                            <a href="{{ route('super-admin.schools.edit', $school) }}" class="btn-ghost">Ubah</a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="aplika-list-divider d-md-none">
            @foreach($schools as $school)
                <div class="aplika-list-row">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div class="min-w-0">
                            <div class="fw-semibold text-truncate">{{ $school->name }}</div>
                            <div class="text-meta tabular-nums">NPSN {{ $school->npsn_or_code }} &middot; TA {{ $school->active_academic_year }}</div>
                        </div>
                        <span class="status-pill {{ $school->status->badgeClass() }}">
                            <span class="status-dot"></span>
                            <span>{{ $school->status->label() }}</span>
                        </span>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-3 mb-2 tabular-nums text-meta-sm">
                        <span class="plan-tag">{{ $school->plan?->name ?? '-' }}</span>
                        <span>Siswa <strong class="text-dark">{{ $school->active_students_count }}/{{ $school->plan?->max_students ?? '∞' }}</strong></span>
                        <span>Akun <strong class="text-dark">{{ $school->users_count }}/{{ $school->plan?->max_users ?? '∞' }}</strong></span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-meta tabular-nums">s/d {{ $school->effectiveExpiresAt()?->format('d M Y') ?? '-' }}</span>
                        <div class="aplika-mobile-actions">
                            <a href="{{ route('super-admin.schools.show', $school) }}" class="btn-ghost">Detail</a>
                            <a href="{{ route('super-admin.schools.edit', $school) }}" class="btn-ghost">Ubah</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if($schools->hasPages())
        <div class="card-body border-top py-3">
            {{ $schools->links() }}
        </div>
    @endif
</div>
@endsection
