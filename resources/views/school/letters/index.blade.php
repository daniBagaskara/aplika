@extends('layouts.app')

@section('title', 'Surat-menyurat')

@section('content')
<div class="aplika-action-row">
    @if($canArchive)
        <nav class="aplika-segmented" aria-label="Filter jenis surat">
            <a href="{{ route('school.letters.index') }}" class="{{ ! request('letter_type') ? 'active' : '' }}">Semua</a>
            <a href="{{ route('school.letters.index', ['letter_type' => 'template_based']) }}" class="{{ request('letter_type') === 'template_based' ? 'active' : '' }}">Template</a>
            <a href="{{ route('school.letters.index', ['letter_type' => 'outgoing']) }}" class="{{ request('letter_type') === 'outgoing' ? 'active' : '' }}">Keluar</a>
            <a href="{{ route('school.letters.index', ['letter_type' => 'incoming']) }}" class="{{ request('letter_type') === 'incoming' ? 'active' : '' }}">Masuk</a>
        </nav>
    @else
        <div class="aplika-page-subtitle">Surat dinas dari template resmi sekolah.</div>
    @endif

    @if(auth()->user()->isSchoolAdmin())
        <div class="d-flex flex-wrap gap-2">
            @if($canCustomTemplates)
                <a href="{{ route('school.letter-templates.index') }}" class="btn btn-aplika-secondary">
                    <i class="bi bi-file-earmark-text me-1"></i> Template
                </a>
            @endif
            <a href="{{ route('school.letters.create') }}" class="btn btn-aplika-primary">
                <i class="bi bi-plus-lg me-1"></i> Buat surat
            </a>
        </div>
    @endif
</div>

<div class="card card-aplika">
    @if($letters->isEmpty())
        <div class="card-body text-center py-5">
            <div class="text-meta-sm mb-3">Belum ada surat tercatat.</div>
            @if(auth()->user()->isSchoolAdmin())
                <a href="{{ route('school.letters.create') }}" class="btn btn-aplika-primary">Buat surat</a>
            @endif
        </div>
    @else
        <div class="table-responsive d-none d-md-block">
            <table class="table table-aplika js-datatable">
                <thead>
                <tr>
                    <th>Nomor surat</th>
                    <th>Tanggal</th>
                    <th>Perihal</th>
                    <th>Tujuan / pengirim</th>
                    <th>Jenis</th>
                    <th class="text-end no-sort">Aksi</th>
                </tr>
                </thead>
                <tbody>
                @foreach($letters as $letter)
                    <tr>
                        <td class="fw-semibold tabular-nums text-nowrap">{{ $letter->letter_number }}</td>
                        <td class="tabular-nums text-nowrap">{{ $letter->letter_date->format('d M Y') }}</td>
                        <td>
                            <div class="fw-medium">{{ $letter->subject }}</div>
                            @if($letter->student)
                                <div class="text-meta">Siswa: {{ $letter->student->full_name }}</div>
                            @endif
                        </td>
                        <td>{{ $letter->recipient_or_sender }}</td>
                        <td><span class="plan-tag">{{ $letter->typeLabel() }}</span></td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('school.letters.show', $letter) }}" class="btn-ghost">Detail</a>
                            <a href="{{ route('school.letters.pdf', $letter) }}" target="_blank" class="btn-ghost">PDF</a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="aplika-list-divider d-md-none">
            @foreach($letters as $letter)
                <div class="aplika-list-row">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <div class="min-w-0">
                            <div class="fw-semibold text-truncate">{{ $letter->subject }}</div>
                            <div class="text-meta tabular-nums">{{ $letter->letter_number }} &middot; {{ $letter->letter_date->format('d M Y') }}</div>
                        </div>
                        <span class="plan-tag">{{ $letter->typeLabel() }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-1">
                        <span class="text-meta-sm text-truncate">{{ $letter->recipient_or_sender }}</span>
                        <div class="aplika-mobile-actions flex-shrink-0">
                            <a href="{{ route('school.letters.show', $letter) }}" class="btn-ghost">Detail</a>
                            <a href="{{ route('school.letters.pdf', $letter) }}" target="_blank" class="btn-ghost">PDF</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
