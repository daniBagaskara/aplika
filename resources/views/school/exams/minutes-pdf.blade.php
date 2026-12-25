@php
    use App\Support\IndonesianFormat;
    $city = $school->resolvedCity();
    $dateText = $examDate ? IndonesianFormat::date($examDate) : '________________________';
    $primaryProctor = $proctors->first();
    $secondProctor = $proctors->get(1);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Berita Acara Ujian — {{ $room->name }}</title>
    <style>
        @page { margin: 16mm 20mm; size: A4 portrait; }
        body { font-family: "Times New Roman", DejaVu Serif, serif; font-size: 11pt; color: #0F172A; line-height: 1.5; margin: 0; }
        .doc-heading { text-align: center; margin: 10px 0 18px; }
        .doc-heading h1 { font-size: 13pt; font-weight: bold; text-transform: uppercase; text-decoration: underline; margin: 0; }
        .doc-heading .sub { font-size: 10.5pt; margin-top: 3px; }
        p { text-align: justify; margin: 0 0 10px; }
        table.info { width: 100%; border-collapse: collapse; margin: 6px 0 14px; font-size: 10.8pt; }
        table.info td { padding: 3px 4px; vertical-align: top; }
        table.info .lbl { width: 34%; }
        table.info .sep { width: 3%; }
        .box-area { border: 1px solid #334155; min-height: 85px; padding: 8px 10px; margin: 6px 0 16px; font-size: 10pt; color: #475569; }
        table.sig { width: 100%; border-collapse: collapse; margin-top: 22px; page-break-inside: avoid; font-size: 10.5pt; }
        table.sig td { width: 50%; text-align: center; vertical-align: top; }
        .sig-gap { height: 58px; }
        .sig-name { font-weight: bold; text-decoration: underline; }
    </style>
</head>
<body>
    @include('pdf.partials.kop-surat', [
        'school' => $school,
        'logoDataUri' => $logoDataUri,
        'showLogo' => true,
    ])

    <div class="doc-heading">
        <h1>Berita Acara Pelaksanaan Ujian</h1>
        <div class="sub">{{ $event->title }} &middot; {{ $event->academicTerm?->label }}</div>
    </div>

    <p>
        Pada hari ini, tanggal <strong>{{ $dateText }}</strong>, telah dilaksanakan
        <strong>{{ $event->title }}</strong> di <strong>{{ $school->name }}</strong>
        dengan rincian pelaksanaan sebagai berikut:
    </p>

    <table class="info">
        <tr><td class="lbl">1. Ruang Ujian</td><td class="sep">:</td><td><strong>{{ $room->name }}</strong>{{ $room->location ? ' ('.$room->location.')' : '' }}</td></tr>
        <tr><td class="lbl">2. Sesi / Waktu</td><td class="sep">:</td><td>{{ $session ? $session->displayLabel() : '________________________' }}</td></tr>
        <tr><td class="lbl">3. Mata Pelajaran</td><td class="sep">:</td><td>{{ $subject?->name ?? '________________________' }}</td></tr>
        <tr><td class="lbl">4. Jumlah Peserta Seharusnya</td><td class="sep">:</td><td><strong>{{ $participantCount }}</strong> orang</td></tr>
        <tr><td class="lbl">5. Jumlah Peserta Hadir</td><td class="sep">:</td><td>_________ orang</td></tr>
        <tr><td class="lbl">6. Jumlah Peserta Tidak Hadir</td><td class="sep">:</td><td>_________ orang (No. Peserta: _________________________)</td></tr>
        <tr><td class="lbl">7. Jumlah Naskah / Berkas Diterima</td><td class="sep">:</td><td>_________ eksemplar</td></tr>
    </table>

    <p style="margin-bottom: 4px;"><strong>Catatan Kejadian Khusus Selama Ujian Berlangsung:</strong></p>
    <div class="box-area">
        (Tuliskan kejadian khusus bila ada, atau tulis “Ujian berlangsung dengan tertib, aman, dan lancar.”)
    </div>

    <p>
        Demikian berita acara ini dibuat dengan sesungguhnya untuk dapat dipergunakan sebagaimana mestinya.
    </p>

    <table class="sig">
        <tr>
            <td>
                <div>Mengetahui,</div>
                <div>{{ $school->signatory_title ?: 'Kepala Sekolah' }}</div>
                <div class="sig-gap"></div>
                <div class="sig-name">{{ $school->signatory_name ?: '________________________' }}</div>
                @if($school->signatory_nip)
                    <div style="font-size: 9.5pt;">NIP. {{ $school->signatory_nip }}</div>
                @endif
            </td>
            <td>
                <div>{{ $city ? $city.', ' : '' }}{{ $examDate ? IndonesianFormat::date($examDate) : IndonesianFormat::date(now()) }}</div>
                <div>Pengawas Ruang Ujian,</div>
                <div class="sig-gap"></div>
                <div class="sig-name">{{ $primaryProctor?->teacher?->full_name ?? '________________________' }}</div>
                @if($secondProctor)
                    <div style="font-size: 9.2pt; margin-top: 2px;">Pendamping: {{ $secondProctor->teacher?->full_name }}</div>
                @endif
            </td>
        </tr>
    </table>
</body>
</html>
