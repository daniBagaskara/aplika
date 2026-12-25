@php
    use App\Support\IndonesianFormat;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $letter->letter_number }} — {{ $letter->subject }}</title>
    <style>
        @page { margin: 16mm 20mm 18mm 25mm; }
        body {
            font-family: 'Times New Roman', 'Liberation Serif', DejaVu Serif, serif;
            font-size: 11pt;
            color: #000000;
            line-height: 1.46;
            margin: 0;
        }
        p { margin: 0 0 10px; }
        .doc-footer {
            position: fixed;
            bottom: -11mm;
            left: 0;
            right: 0;
            border-top: 0.6px solid #CBD5E1;
            padding-top: 3px;
            font-family: DejaVu Sans, sans-serif;
            font-size: 7.2pt;
            color: #64748B;
        }
    </style>
</head>
<body>
<div class="doc-footer">
    Arsip Resmi {{ $school->name }} &middot; {{ $letter->letter_number }}
    @if($letter->verification_code)
        &middot; Kode {{ $letter->verification_code }}
    @endif
    &middot; Dicetak {{ IndonesianFormat::dateTime(now()) }}
</div>

@include('pdf.partials.kop-surat', [
    'school' => $school,
    'logoDataUri' => $logoDataUri,
    'secondaryLogoDataUri' => $secondaryLogoDataUri ?? null,
    'showLogo' => true,
])

@if($letter->isCertificateLayout())
    @include('school.letters.partials.certificate-body', [
        'school' => $school,
        'letter' => $letter,
        'signatureDataUri' => $signatureDataUri ?? null,
        'stampDataUri' => $stampDataUri ?? null,
        'qrDataUri' => $qrDataUri ?? null,
    ])
@else
    @include('school.letters.partials.official-body', [
        'school' => $school,
        'letter' => $letter,
        'signatureDataUri' => $signatureDataUri ?? null,
        'stampDataUri' => $stampDataUri ?? null,
        'qrDataUri' => $qrDataUri ?? null,
    ])
@endif
</body>
</html>
