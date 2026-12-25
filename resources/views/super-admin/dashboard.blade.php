@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Ringkasan sekolah, kuota, dan langganan aktif.</div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('super-admin.invoices.create') }}" class="btn btn-aplika-secondary">
            <i class="bi bi-receipt me-1"></i> Buat tagihan
        </a>
        <a href="{{ route('super-admin.schools.create') }}" class="btn btn-aplika-primary">
            <i class="bi bi-plus-lg me-1"></i> Tambah sekolah
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-buildings"></i><span>Total sekolah</span></div>
                <div class="kpi-value">{{ number_format($totalSchools) }}</div>
                <div class="kpi-meta tabular-nums">{{ $activeSchools }} aktif, {{ $lockedSchools }} terkunci</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-mortarboard"></i><span>Siswa aktif</span></div>
                <div class="kpi-value">{{ number_format($totalActiveStudents) }}</div>
                <div class="kpi-meta tabular-nums">{{ number_format($totalStudentAccounts) }} akun siswa &middot; {{ number_format($totalSchoolUsers) }} staf</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-cash-stack"></i><span>Pendapatan lunas</span></div>
                <div class="kpi-value kpi-value-currency">Rp {{ number_format($paidRevenue, 0, ',', '.') }}</div>
                <div class="kpi-meta">Pembayaran terverifikasi</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-receipt"></i><span>Tagihan menunggu</span></div>
                <div class="kpi-value">{{ number_format($unpaidCount) }}</div>
                <div class="kpi-meta">
                    <a href="{{ route('super-admin.invoices.index', ['status' => 'unpaid']) }}" class="text-decoration-none fw-medium text-aplika-primary">
                        Kelola pembayaran
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="card card-aplika h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="aplika-section-title">Sekolah terbaru</h2>
                <a href="{{ route('super-admin.schools.index') }}" class="btn-ghost">Lihat semua</a>
            </div>

            @if($recentSchools->isEmpty())
                <div class="card-body text-center py-5">
                    <div class="text-meta-sm mb-3">Belum ada sekolah terdaftar.</div>
                    <a href="{{ route('super-admin.schools.create') }}" class="btn btn-aplika-primary">Tambah sekolah</a>
                </div>
            @else
                <div class="table-responsive d-none d-md-block">
                    <table class="table table-aplika">
                        <thead>
                        <tr>
                            <th class="col-w-identity">Sekolah</th>
                            <th>Paket</th>
                            <th>Siswa</th>
                            <th>Akun portal</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($recentSchools as $school)
                            @php
                                $saMax = $school->plan?->max_student_accounts;
                                $saPct = ($saMax && $saMax > 0) ? min(100, (int) round(($school->student_accounts_count / $saMax) * 100)) : 0;
                                $saBarClass = $saPct >= 95 ? 'quota-danger' : ($saPct >= 80 ? 'quota-warn' : '');
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $school->name }}</div>
                                    <div class="text-meta tabular-nums text-nowrap">NPSN {{ $school->npsn_or_code }}</div>
                                </td>
                                <td><span class="plan-tag">{{ $school->plan?->name ?? '-' }}</span></td>
                                <td class="tabular-nums text-nowrap">
                                    <div class="fw-medium">{{ $school->active_students_count }}</div>
                                    <div class="text-meta">{{ $school->staff_users_count }} staf</div>
                                </td>
                                <td class="tabular-nums text-nowrap">
                                    @if(! $school->plan?->allowsStudentPortal())
                                        <span class="text-muted">&mdash;</span>
                                    @else
                                        <div>
                                            <span class="fw-medium">{{ $school->student_accounts_count }}</span>
                                            <span class="text-muted">/ {{ $saMax ? number_format($saMax) : '∞' }}</span>
                                        </div>
                                        @if($saMax)
                                            <div class="quota-progress">
                                                <div class="quota-progress-bar {{ $saBarClass }}" style="width: {{ $saPct }}%;"></div>
                                            </div>
                                        @endif
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    <span class="status-pill {{ $school->status->badgeClass() }}">
                                        <span class="status-dot"></span>
                                        <span>{{ $school->status->label() }}</span>
                                    </span>
                                    <div class="text-meta tabular-nums mt-1">{{ $school->effectiveExpiresAt()?->format('d M Y') ?? '-' }}</div>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('super-admin.schools.show', $school) }}" class="btn-ghost">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="aplika-list-divider d-md-none">
                    @foreach($recentSchools as $school)
                        @php
                            $saMax = $school->plan?->max_student_accounts;
                        @endphp
                        <div class="aplika-list-row">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div class="min-w-0">
                                    <div class="fw-semibold text-truncate">{{ $school->name }}</div>
                                    <div class="text-meta tabular-nums">NPSN {{ $school->npsn_or_code }}</div>
                                </div>
                                <span class="status-pill {{ $school->status->badgeClass() }}">
                                    <span class="status-dot"></span>
                                    <span>{{ $school->status->label() }}</span>
                                </span>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-3 mb-2 tabular-nums text-meta-sm">
                                <span class="plan-tag">{{ $school->plan?->name ?? '-' }}</span>
                                <span>Siswa <strong class="text-dark">{{ $school->active_students_count }}</strong></span>
                                @if($school->plan?->allowsStudentPortal())
                                    <span>Portal <strong class="text-dark">{{ $school->student_accounts_count }}/{{ $saMax ? number_format($saMax) : '∞' }}</strong></span>
                                @endif
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-meta tabular-nums">s/d {{ $school->effectiveExpiresAt()?->format('d M Y') ?? '-' }}</span>
                                <a href="{{ route('super-admin.schools.show', $school) }}" class="btn-ghost px-2">Detail</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card card-aplika h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="aplika-section-title">Distribusi paket</h2>
                <a href="{{ route('super-admin.plans.index') }}" class="btn-ghost">Atur paket</a>
            </div>
            <div class="aplika-list-divider">
                @foreach($plans as $plan)
                    @php
                        $planShare = $totalSchools > 0 ? (int) round(($plan->schools_count / $totalSchools) * 100) : 0;
                    @endphp
                    <div class="aplika-list-row">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fw-semibold">{{ $plan->name }}</span>
                            <span class="plan-tag tabular-nums">{{ $plan->schools_count }} sekolah</span>
                        </div>
                        <div class="text-meta tabular-nums mb-2">
                            Maks. {{ $plan->max_students ?? '∞' }} siswa, {{ $plan->max_users ?? '∞' }} staf
                        </div>
                        <div class="quota-progress mb-2">
                            <div class="quota-progress-bar quota-blue" style="width: {{ $planShare }}%;"></div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center tabular-nums text-meta-sm">
                            <span class="fw-semibold text-dark">Rp {{ number_format((float) $plan->monthly_price, 0, ',', '.') }}/bln</span>
                            <span>{{ $planShare }}%</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
