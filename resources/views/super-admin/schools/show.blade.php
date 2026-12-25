@extends('layouts.app')

@section('title', $school->name)

@section('content')
<div class="aplika-action-row">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="plan-tag">{{ $school->plan?->name ?? '-' }}</span>
        <span class="status-pill {{ $school->status->badgeClass() }}">
            <span class="status-dot"></span>
            <span>{{ $school->status->label() }}</span>
        </span>
        <span class="text-meta-sm tabular-nums">NPSN {{ $school->npsn_or_code }} &middot; TA {{ $school->active_academic_year }}</span>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('super-admin.schools.index') }}" class="btn btn-aplika-secondary">Kembali</a>
        <a href="{{ route('super-admin.invoices.create', ['school_id' => $school->id]) }}" class="btn btn-aplika-secondary">
            <i class="bi bi-receipt me-1"></i> Buat tagihan
        </a>
        <a href="{{ route('super-admin.schools.edit', $school) }}" class="btn btn-aplika-primary">Ubah pengaturan</a>
    </div>
</div>

@if(session('reset_credential'))
    @php $cred = session('reset_credential'); @endphp
    <div class="info-callout mb-3">
        <div class="fw-semibold text-dark mb-1">Kata sandi sementara untuk {{ $cred['name'] }} (sampaikan ke admin/staf terkait):</div>
        <div class="tabular-nums small">
            Email: <strong>{{ $cred['email'] }}</strong> &middot;
            Kata sandi baru: <code class="fs-6 fw-bold">{{ $cred['password'] }}</code>
        </div>
        <div class="text-meta mt-1">Pesan ini hanya tampil sekali. Pengguna wajib menggantinya saat login berikutnya.</div>
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-6 col-md-4">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-mortarboard"></i><span>Siswa aktif</span></div>
                <div class="kpi-value">
                    {{ number_format($activeStudentsCount) }}
                    <span class="kpi-suffix">/ {{ $school->plan?->max_students ?? '∞' }}</span>
                </div>
                <div class="kpi-meta">{{ $school->email ?: 'Tanpa email sekolah' }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-people"></i><span>Akun pengguna</span></div>
                <div class="kpi-value">
                    {{ number_format($users->count()) }}
                    <span class="kpi-suffix">/ {{ $school->plan?->max_users ?? '∞' }}</span>
                </div>
                <div class="kpi-meta">Termasuk admin &amp; staf</div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-calendar-check"></i><span>Masa berlaku</span></div>
                <div class="kpi-value kpi-value-currency">
                    {{ $school->effectiveExpiresAt()?->format('d M Y') ?? 'Belum diatur' }}
                </div>
                <div class="kpi-meta fw-medium {{ $school->isOperationalAccessAllowed() ? 'text-aplika-active' : 'text-aplika-danger' }}">
                    {{ $school->isOperationalAccessAllowed() ? 'Akses operasional aktif' : 'Akses operasional dikunci' }}
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card card-aplika h-100">
            <div class="card-header">
                <h2 class="aplika-section-title">Akun pengguna</h2>
            </div>
            @if($users->isEmpty())
                <div class="card-body text-center py-5 text-meta-sm">Belum ada akun pengguna.</div>
            @else
                <div class="table-responsive d-none d-md-block">
                    <table class="table table-aplika">
                        <thead>
                        <tr>
                            <th>Pengguna</th>
                            <th>Peran</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($users as $u)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $u->name }}</div>
                                    <div class="text-meta">{{ $u->email }}</div>
                                </td>
                                <td class="text-nowrap">{{ $u->role->label() }}</td>
                                <td>
                                    <span class="status-pill {{ $u->is_active ? 'status-active' : 'status-danger' }}">
                                        <span class="status-dot"></span>
                                        <span>{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    @unless($u->isSuperAdmin())
                                        <form method="POST" action="{{ route('super-admin.schools.users.reset-password', [$school, $u]) }}"
                                              onsubmit="return confirm('Reset kata sandi {{ $u->name }} ke sandi sementara acak?');">
                                            @csrf
                                            <button type="submit" class="btn-ghost">Reset sandi</button>
                                        </form>
                                    @endunless
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="aplika-list-divider d-md-none">
                    @foreach($users as $u)
                        <div class="aplika-list-row">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="min-w-0">
                                    <div class="fw-semibold text-truncate">{{ $u->name }}</div>
                                    <div class="text-meta text-truncate">{{ $u->email }}</div>
                                    <div class="text-meta mt-1">{{ $u->role->label() }}</div>
                                </div>
                                <span class="status-pill {{ $u->is_active ? 'status-active' : 'status-danger' }}">
                                    <span class="status-dot"></span>
                                    <span>{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                </span>
                            </div>
                            @unless($u->isSuperAdmin())
                                <div class="mt-2">
                                    <form method="POST" action="{{ route('super-admin.schools.users.reset-password', [$school, $u]) }}"
                                          onsubmit="return confirm('Reset kata sandi {{ $u->name }}?');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-aplika-secondary">Reset sandi</button>
                                    </form>
                                </div>
                            @endunless
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card card-aplika h-100">
            <div class="card-header">
                <h2 class="aplika-section-title">Riwayat tagihan</h2>
            </div>
            @if($invoices->isEmpty())
                <div class="card-body text-center py-5 text-meta-sm">Belum ada riwayat tagihan.</div>
            @else
                <div class="table-responsive d-none d-md-block">
                    <table class="table table-aplika">
                        <thead>
                        <tr>
                            <th>No. tagihan</th>
                            <th>Paket &amp; siklus</th>
                            <th>Nominal</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($invoices as $inv)
                            <tr>
                                <td class="tabular-nums text-nowrap">
                                    <div class="fw-semibold">{{ $inv->invoice_number }}</div>
                                    <div class="text-meta">{{ $inv->period_start?->format('d/m/Y') }} &ndash; {{ $inv->period_end?->format('d/m/Y') }}</div>
                                </td>
                                <td>
                                    <span class="plan-tag">{{ $inv->plan?->name }}</span>
                                    <div class="text-meta mt-1">{{ $inv->billing_cycle->label() }}</div>
                                </td>
                                <td class="tabular-nums text-nowrap fw-medium">Rp {{ number_format((float) $inv->amount, 0, ',', '.') }}</td>
                                <td>
                                    <span class="status-pill {{ $inv->status->badgeClass() }}">
                                        <span class="status-dot"></span>
                                        <span>{{ $inv->status->label() }}</span>
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    @if($inv->status === \App\Enums\InvoiceStatus::Unpaid)
                                        <form method="POST" action="{{ route('super-admin.invoices.mark-paid', $inv) }}" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-aplika-primary">Tandai lunas</button>
                                        </form>
                                    @else
                                        <span class="text-meta tabular-nums">{{ $inv->paid_at?->format('d M Y') ?? '-' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="aplika-list-divider d-md-none">
                    @foreach($invoices as $inv)
                        <div class="aplika-list-row">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <div class="fw-semibold tabular-nums">{{ $inv->invoice_number }}</div>
                                    <div class="text-meta">{{ $inv->plan?->name }} &middot; {{ $inv->billing_cycle->label() }}</div>
                                </div>
                                <span class="status-pill {{ $inv->status->badgeClass() }}">
                                    <span class="status-dot"></span>
                                    <span>{{ $inv->status->label() }}</span>
                                </span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-semibold tabular-nums">Rp {{ number_format((float) $inv->amount, 0, ',', '.') }}</span>
                                @if($inv->status === \App\Enums\InvoiceStatus::Unpaid)
                                    <form method="POST" action="{{ route('super-admin.invoices.mark-paid', $inv) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-aplika-primary">Tandai lunas</button>
                                    </form>
                                @else
                                    <span class="text-meta tabular-nums">{{ $inv->paid_at?->format('d M Y') ?? '-' }}</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
