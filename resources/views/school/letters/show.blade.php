@extends('layouts.app')

@section('title', ($isPreview ?? false) ? 'Pratinjau surat' : 'Detail surat')

@section('content')
<div class="aplika-action-row no-print">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="plan-tag">{{ $letter->layoutLabel() }}</span>
        <span class="plan-tag tabular-nums">{{ $letter->resolvedPaperSize() }}</span>
        <span class="text-meta-sm tabular-nums">{{ $letter->letter_number }}</span>
        @if($isPreview ?? false)
            <span class="status-pill status-warning"><span class="status-dot"></span><span>Pratinjau belum disimpan</span></span>
        @endif
    </div>
    <div class="d-flex flex-wrap gap-2">
        @if(! ($isPreview ?? false))
            <a href="{{ route('school.letters.index') }}" class="btn btn-aplika-secondary">Kembali</a>
            <button type="button" onclick="window.print()" class="btn btn-aplika-secondary">
                <i class="bi bi-printer me-1"></i> Cetak
            </button>
            <a href="{{ route('school.letters.pdf', $letter) }}" target="_blank" class="btn btn-aplika-secondary">
                <i class="bi bi-box-arrow-up-right me-1"></i> Buka PDF
            </a>
            <a href="{{ route('school.letters.pdf', [$letter, 'download' => 1]) }}" class="btn btn-aplika-primary">
                <i class="bi bi-download me-1"></i> Unduh PDF
            </a>
        @else
            <button type="button" onclick="window.close()" class="btn btn-aplika-secondary">Tutup pratinjau</button>
            <button type="button" onclick="window.print()" class="btn btn-aplika-primary">
                <i class="bi bi-printer me-1"></i> Cetak pratinjau
            </button>
        @endif
    </div>
</div>

<div class="letter-desk">
    <div class="letter-paper-preview {{ $letter->resolvedPaperSize() === 'F4' ? 'is-f4' : '' }}">
        @include('pdf.partials.kop-surat', [
            'school' => $school,
            'logoDataUri' => $logoDataUri ?? $school->logoBase64DataUri(),
            'secondaryLogoDataUri' => $secondaryLogoDataUri ?? $school->secondaryLogoBase64DataUri(),
            'showLogo' => true,
        ])

        @if($letter->isCertificateLayout())
            @include('school.letters.partials.certificate-body', [
                'school' => $school,
                'letter' => $letter,
                'signatureDataUri' => $signatureDataUri ?? $school->signatureBase64DataUri(),
                'stampDataUri' => $stampDataUri ?? $school->stampBase64DataUri(),
                'qrDataUri' => $qrDataUri ?? null,
            ])
        @else
            @include('school.letters.partials.official-body', [
                'school' => $school,
                'letter' => $letter,
                'signatureDataUri' => $signatureDataUri ?? $school->signatureBase64DataUri(),
                'stampDataUri' => $stampDataUri ?? $school->stampBase64DataUri(),
                'qrDataUri' => $qrDataUri ?? null,
            ])
        @endif
    </div>
</div>
@endsection
