@extends('layouts.app')

@section('title', 'Template surat')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Template surat kustom dengan variabel dinamis.</div>
    <div class="d-flex gap-2">
        <a href="{{ route('school.letters.index') }}" class="btn btn-aplika-secondary">Kembali</a>
        <a href="{{ route('school.letter-templates.create') }}" class="btn btn-aplika-primary">
            <i class="bi bi-plus-lg me-1"></i> Tambah template
        </a>
    </div>
</div>

<div class="card card-aplika">
    @if($templates->isEmpty())
        <div class="card-body text-center py-5">
            <div class="text-meta-sm mb-3">Belum ada template surat dibuat.</div>
            <a href="{{ route('school.letter-templates.create') }}" class="btn btn-aplika-primary">Tambah template</a>
        </div>
    @else
        <div class="table-responsive d-none d-md-block">
            <table class="table table-aplika js-datatable">
                <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama template</th>
                    <th>Perihal utama</th>
                    <th>Status</th>
                    <th class="text-end no-sort">Aksi</th>
                </tr>
                </thead>
                <tbody>
                @foreach($templates as $tpl)
                    <tr>
                        <td class="fw-semibold tabular-nums">{{ $tpl->code }}</td>
                        <td class="fw-semibold">{{ $tpl->name }}</td>
                        <td>{{ $tpl->default_subject }}</td>
                        <td>
                            <span class="status-pill {{ $tpl->is_active ? 'status-active' : 'status-neutral' }}">
                                <span class="status-dot"></span>
                                <span>{{ $tpl->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('school.letters.create', ['custom_template_id' => $tpl->id]) }}" class="btn-ghost">Gunakan</a>
                            <a href="{{ route('school.letter-templates.edit', $tpl) }}" class="btn-ghost">Ubah</a>
                            <form method="POST" action="{{ route('school.letter-templates.destroy', $tpl) }}" class="d-inline" onsubmit="return confirm('Hapus template {{ $tpl->name }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-ghost text-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="aplika-list-divider d-md-none">
            @foreach($templates as $tpl)
                <div class="aplika-list-row">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <div>
                            <div class="fw-semibold">{{ $tpl->name }}</div>
                            <div class="text-meta tabular-nums">{{ $tpl->code }} &middot; {{ $tpl->default_subject }}</div>
                        </div>
                        <span class="status-pill {{ $tpl->is_active ? 'status-active' : 'status-neutral' }}">
                            <span class="status-dot"></span>
                            <span>{{ $tpl->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </span>
                    </div>
                    <div class="aplika-mobile-actions justify-content-end pt-1">
                        <a href="{{ route('school.letters.create', ['custom_template_id' => $tpl->id]) }}" class="btn-ghost">Gunakan</a>
                        <a href="{{ route('school.letter-templates.edit', $tpl) }}" class="btn-ghost">Ubah</a>
                        <form method="POST" action="{{ route('school.letter-templates.destroy', $tpl) }}" onsubmit="return confirm('Hapus template {{ $tpl->name }}?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-ghost text-danger">Hapus</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
