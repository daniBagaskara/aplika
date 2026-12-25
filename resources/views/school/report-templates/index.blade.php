@extends('layouts.app')

@section('title', 'Template raport')

@section('content')
<div class="aplika-action-row">
    <span class="aplika-page-subtitle">Kurikulum Merdeka, K13, atau kustom.</span>
    @if(auth()->user()->isSchoolAdmin())
        <a href="{{ route('school.report-templates.create') }}" class="btn btn-aplika-primary"><i class="bi bi-plus-lg me-1"></i>Template baru</a>
    @endif
</div>

<div class="card card-aplika">
    @if($templates->isEmpty())
        <div class="card-body text-center py-5 text-meta-sm">Belum ada template raport.</div>
    @else
        <div class="table-responsive d-none d-md-block">
            <table class="table table-aplika">
                <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama</th>
                    <th>Kurikulum</th>
                    <th>Bobot (T/UTS/UAS)</th>
                    <th>Kertas</th>
                    <th>Status</th>
                    @if(auth()->user()->isSchoolAdmin())<th class="text-end">Aksi</th>@endif
                </tr>
                </thead>
                <tbody>
                @foreach($templates as $tpl)
                    <tr>
                        <td class="tabular-nums fw-semibold">{{ $tpl->code }}</td>
                        <td class="fw-semibold">{{ $tpl->name }}</td>
                        <td><span class="plan-tag">{{ $tpl->curriculumLabel() }}</span></td>
                        <td class="tabular-nums">{{ $tpl->weight_assignment }}/{{ $tpl->weight_midterm }}/{{ $tpl->weight_final }}%</td>
                        <td>{{ $tpl->paper_size }}</td>
                        <td>
                            @if($tpl->is_default)
                                <span class="status-pill status-active"><span class="status-dot"></span><span>Utama</span></span>
                            @else
                                <span class="status-pill status-neutral"><span class="status-dot"></span><span>Aktif</span></span>
                            @endif
                        </td>
                        @if(auth()->user()->isSchoolAdmin())
                            <td class="text-end text-nowrap">
                                <a href="{{ route('school.report-templates.edit', $tpl) }}" class="btn-ghost">Ubah</a>
                                <form method="POST" action="{{ route('school.report-templates.destroy', $tpl) }}" class="d-inline" onsubmit="return confirm('Hapus template?');">
                                    @csrf @method('DELETE')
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
            @foreach($templates as $tpl)
                <div class="aplika-list-row">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <div class="fw-semibold">{{ $tpl->name }}</div>
                            <div class="text-meta tabular-nums">{{ $tpl->code }} &middot; {{ $tpl->paper_size }}</div>
                        </div>
                        <span class="status-pill {{ $tpl->is_default ? 'status-active' : 'status-neutral' }}">
                            <span class="status-dot"></span><span>{{ $tpl->is_default ? 'Utama' : 'Aktif' }}</span>
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-meta-sm tabular-nums">{{ $tpl->curriculumLabel() }} &middot; {{ $tpl->weight_assignment }}/{{ $tpl->weight_midterm }}/{{ $tpl->weight_final }}%</span>
                        @if(auth()->user()->isSchoolAdmin())
                            <div class="aplika-mobile-actions">
                                <a href="{{ route('school.report-templates.edit', $tpl) }}" class="btn-ghost">Ubah</a>
                                <form method="POST" action="{{ route('school.report-templates.destroy', $tpl) }}" onsubmit="return confirm('Hapus template?');">
                                    @csrf @method('DELETE')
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
