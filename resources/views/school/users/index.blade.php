@extends('layouts.app')

@section('title', 'Akun staf')

@section('content')
<div class="aplika-action-row">
    <div class="d-flex flex-wrap align-items-center gap-2 tabular-nums">
        <span class="plan-tag">Terpakai {{ $usage['users_used'] }} / {{ $usage['users_max'] ?? '∞' }}</span>
        <span class="text-meta-sm">Paket {{ $school->plan?->name }}</span>
    </div>
    <a href="{{ route('school.users.create') }}" class="btn btn-aplika-primary">
        <i class="bi bi-plus-lg me-1"></i> Tambah staf
    </a>
</div>

@if(session('reset_credential'))
    @php $cred = session('reset_credential'); @endphp
    <div class="info-callout mb-3">
        <div class="fw-semibold text-dark mb-1">Kata sandi sementara untuk {{ $cred['name'] }} (catat &amp; sampaikan langsung):</div>
        <div class="tabular-nums small">
            Email: <strong>{{ $cred['email'] }}</strong> &middot;
            Kata sandi baru: <code class="fs-6 fw-bold">{{ $cred['password'] }}</code>
        </div>
        <div class="text-meta mt-1">Pesan ini hanya tampil sekali. Pengguna wajib menggantinya saat login berikutnya.</div>
    </div>
@endif

<div class="card card-aplika">
    @if($users->isEmpty())
        <div class="card-body text-center py-5">
            <div class="text-meta-sm mb-3">Belum ada akun staf tambahan.</div>
            <a href="{{ route('school.users.create') }}" class="btn btn-aplika-primary">Tambah staf</a>
        </div>
    @else
        <div class="table-responsive d-none d-md-block">
            <table class="table table-aplika">
                <thead>
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Peran</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
                </thead>
                <tbody>
                @foreach($users as $u)
                    <tr>
                        <td class="fw-semibold">
                            {{ $u->name }}
                            @if((int) auth()->id() === (int) $u->id)
                                <span class="plan-tag ms-1">Anda</span>
                            @endif
                        </td>
                        <td>{{ $u->email }}</td>
                        <td>{{ $u->role->label() }}</td>
                        <td>
                            <span class="status-pill {{ $u->is_active ? 'status-active' : 'status-danger' }}">
                                <span class="status-dot"></span>
                                <span>{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('school.users.edit', $u) }}" class="btn-ghost">Ubah</a>
                            @if((int) auth()->id() !== (int) $u->id)
                                <form method="POST" action="{{ route('school.users.reset-password', $u) }}"
                                      class="d-inline"
                                      onsubmit="return confirm('Reset kata sandi {{ $u->name }} ke sandi sementara acak?');">
                                    @csrf
                                    <button type="submit" class="btn-ghost">Reset sandi</button>
                                </form>
                                <form method="POST" action="{{ route('school.users.destroy', $u) }}"
                                      class="d-inline"
                                      onsubmit="return confirm('Hapus akun {{ $u->name }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-ghost text-danger">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="aplika-list-divider d-md-none">
            @foreach($users as $u)
                <div class="aplika-list-row">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <div class="min-w-0">
                            <div class="fw-semibold text-truncate">{{ $u->name }}</div>
                            <div class="text-meta text-truncate">{{ $u->email }}</div>
                        </div>
                        <span class="status-pill {{ $u->is_active ? 'status-active' : 'status-danger' }}">
                            <span class="status-dot"></span>
                            <span>{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-1">
                        <span class="text-meta-sm">{{ $u->role->label() }}</span>
                        <div class="aplika-mobile-actions">
                            <a href="{{ route('school.users.edit', $u) }}" class="btn-ghost">Ubah</a>
                            @if((int) auth()->id() !== (int) $u->id)
                                <form method="POST" action="{{ route('school.users.reset-password', $u) }}" onsubmit="return confirm('Reset kata sandi {{ $u->name }}?');">
                                    @csrf
                                    <button type="submit" class="btn-ghost">Reset sandi</button>
                                </form>
                                <form method="POST" action="{{ route('school.users.destroy', $u) }}" onsubmit="return confirm('Hapus akun {{ $u->name }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-ghost text-danger">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if($users->hasPages())
        <div class="card-body border-top py-3">
            {{ $users->links() }}
        </div>
    @endif
</div>
@endsection
