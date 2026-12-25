@php
    use App\Support\IndonesianFormat;
    $city = $school->resolvedCity();
    $letterDate = IndonesianFormat::date($letter->letter_date);
    $attachmentText = trim((string) ($letter->attachment_label ?: '-'));
@endphp

<table class="letter-official-meta" style="width: 100%; border-collapse: collapse; margin-bottom: 18px; font-size: 11pt;">
    <tr>
        <td style="width: 64%; vertical-align: top;">
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="width: 82px; padding: 1.5px 0; vertical-align: top;">Nomor</td>
                    <td style="width: 12px; text-align: center; padding: 1.5px 0; vertical-align: top;">:</td>
                    <td style="padding: 1.5px 0; vertical-align: top;">{{ $letter->letter_number }}</td>
                </tr>
                <tr>
                    <td style="width: 82px; padding: 1.5px 0; vertical-align: top;">Lampiran</td>
                    <td style="width: 12px; text-align: center; padding: 1.5px 0; vertical-align: top;">:</td>
                    <td style="padding: 1.5px 0; vertical-align: top;">{{ $attachmentText }}</td>
                </tr>
                <tr>
                    <td style="width: 82px; padding: 1.5px 0; vertical-align: top;">Perihal</td>
                    <td style="width: 12px; text-align: center; padding: 1.5px 0; vertical-align: top;">:</td>
                    <td style="padding: 1.5px 0; vertical-align: top;"><strong>{{ $letter->subject }}</strong></td>
                </tr>
            </table>
        </td>
        <td style="width: 36%; text-align: right; vertical-align: top;">
            {{ $city ? $city.', ' : '' }}{{ $letterDate }}
        </td>
    </tr>
</table>

<div style="margin: 8px 0 18px; font-size: 11pt; line-height: 1.45;">
    Yth. <strong>{{ $letter->recipient_or_sender }}</strong><br>
    @if($letter->student)
        Siswa {{ $letter->student->academicClass?->name ?? '' }} (NIS {{ $letter->student->nis }})<br>
    @endif
    di<br>
    <span style="padding-left: 18px;">Tempat</span>
</div>

<div style="margin-bottom: 10px; font-size: 11pt;">Dengan hormat,</div>

<div style="text-align: justify; white-space: pre-line; margin-bottom: 20px; line-height: 1.5; font-size: 11pt;">{{ trim((string) $letter->body_or_file) }}</div>

@include('pdf.partials.letter-signature', [
    'school' => $school,
    'letter' => $letter,
    'signatureDataUri' => $signatureDataUri ?? null,
    'stampDataUri' => $stampDataUri ?? null,
    'qrDataUri' => $qrDataUri ?? null,
    'showDateInSign' => false,
])
