@php
    use App\Support\IndonesianFormat;
    $city = $school->resolvedCity();
    $dateLabel = $examDate ? IndonesianFormat::date($examDate) : '______________________';
    $primaryProctor = $proctors->first();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Daftar Hadir Ujian — {{ $room->name }}</title>
    <style>
        @page { margin: 13mm 15mm 16mm 15mm; size: A4 portrait; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.8px; color: #0F172A; line-height: 1.4; margin: 0; }
        .doc-title { text-align: center; margin: 8px 0 12px; }
        .doc-title h1 { font-size: 12.5px; text-transform: uppercase; letter-spacing: 0.6px; margin: 0; color: #0B1F3A; }
        .doc-title .sub { font-size: 8.8px; color: #475569; margin-top: 2px; }

        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 8.6px; background: #F8FAFC; border: 0.8px solid #CBD5E1; }
        table.meta td { padding: 4px 8px; vertical-align: top; }
        table.meta .k { color: #64748B; width: 16%; }
        table.meta .v { font-weight: bold; color: #0B1F3A; width: 34%; }

        table.sheet { width: 100%; border-collapse: collapse; font-size: 8.4px; margin-bottom: 12px; }
        table.sheet th {
            background: #0B1F3A; color: #FFFFFF; padding: 6px 6px; font-size: 7.7px;
            text-transform: uppercase; letter-spacing: 0.4px; border: 0.7px solid #0B1F3A;
        }
        table.sheet td { border: 0.7px solid #94A3B8; padding: 7px 6px; vertical-align: middle; }
        .center { text-align: center; }
        .sig-cell { width: 22%; color: #94A3B8; font-size: 7.4px; vertical-align: top !important; }

        table.summary { width: 100%; border-collapse: collapse; margin-top: 8px; page-break-inside: avoid; }
        table.summary td { vertical-align: top; }
        .rekap-box { border: 0.8px solid #CBD5E1; background: #F8FAFC; padding: 8px 11px; font-size: 8.3px; }
        .sig-box { text-align: center; font-size: 8.6px; }
        .sig-gap { height: 48px; }
        .sig-name { font-weight: bold; text-decoration: underline; }
    </style>
</head>
<body>
    @include('pdf.partials.kop-surat', [
        'school' => $school,
        'logoDataUri' => $logoDataUri,
        'showLogo' => true,
        'compact' => true,
    ])

    <div class="doc-title">
        <h1>Daftar Hadir Peserta Ujian</h1>
        <div class="sub">{{ $event->title }} &middot; {{ $event->academicTerm?->label }}</div>
    </div>

    <table class="meta">
        <tr>
            <td class="k">Ruang Ujian</td>
            <td class="v">: {{ $room->name }}{{ $room->location ? ' ('.$room->location.')' : '' }}</td>
            <td class="k">Hari / Tanggal</td>
            <td class="v">: {{ $dateLabel }}</td>
        </tr>
        <tr>
            <td class="k">Sesi / Waktu</td>
            <td class="v">: {{ $session ? $session->displayLabel() : 'Semua Sesi' }}</td>
            <td class="k">Mata Pelajaran</td>
            <td class="v">: {{ $subject?->name ?? '______________________' }}</td>
        </tr>
        <tr>
            <td class="k">Jumlah Peserta</td>
            <td class="v">: {{ $cards->count() }} siswa (Kapasitas {{ $room->capacity }})</td>
            <td class="k">Pengawas</td>
            <td class="v">: {{ $primaryProctor?->teacher?->full_name ?? '______________________' }}</td>
        </tr>
    </table>

    <table class="sheet">
        <thead>
        <tr>
            <th class="center" style="width: 30px;">No</th>
            <th class="center" style="width: 50px;">Kursi</th>
            <th style="width: 17%;">No. Peserta</th>
            <th>Nama Lengkap Peserta</th>
            <th class="center" style="width: 11%;">Kelas</th>
            <th colspan="2" class="center" style="width: 28%;">Tanda Tangan</th>
        </tr>
        </thead>
        <tbody>
        @forelse($cards as $idx => $card)
            @php $num = $idx + 1; @endphp
            <tr>
                <td class="center">{{ $num }}</td>
                <td class="center" style="font-weight: bold;">{{ $card->seat_number ?? '-' }}</td>
                <td style="font-weight: bold; color: #0B1F3A;">{{ $card->participant_number }}</td>
                <td>{{ strtoupper($card->student?->full_name ?? '-') }}</td>
                <td class="center">{{ $card->student?->academicClass?->name ?? '-' }}</td>
                <td class="sig-cell" style="width: 14%;">{{ $num % 2 === 1 ? "{$num}." : '' }}</td>
                <td class="sig-cell" style="width: 14%;">{{ $num % 2 === 0 ? "{$num}." : '' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="center" style="padding: 18px; color: #64748B;">Belum ada peserta ditempatkan di ruang &amp; sesi ini.</td>
            </tr>
        @endforelse
        </tbody>
    </table>

    <table class="summary">
        <tr>
            <td style="width: 48%; padding-right: 16px;">
                <div class="rekap-box">
                    <strong>Rekapitulasi Kehadiran:</strong>
                    <table style="width: 100%; border-collapse: collapse; margin-top: 4px; font-size: 8.2px;">
                        <tr><td style="padding: 2px 0;">Jumlah Peserta Terdaftar</td><td style="text-align: right;"><strong>{{ $cards->count() }}</strong> orang</td></tr>
                        <tr><td style="padding: 2px 0;">Jumlah Peserta Hadir</td><td style="text-align: right;">_______ orang</td></tr>
                        <tr><td style="padding: 2px 0;">Jumlah Peserta Tidak Hadir</td><td style="text-align: right;">_______ orang</td></tr>
                    </table>
                </div>
            </td>
            <td style="width: 26%;" class="sig-box">
                <div>Pengawas Pendamping,</div>
                <div class="sig-gap"></div>
                <div class="sig-name">{{ $proctors->get(1)?->teacher?->full_name ?? '____________________' }}</div>
            </td>
            <td style="width: 26%;" class="sig-box">
                <div>{{ $city ? $city.', ' : '' }}{{ $examDate ? IndonesianFormat::date($examDate) : IndonesianFormat::date(now()) }}</div>
                <div>Pengawas Utama,</div>
                <div class="sig-gap"></div>
                <div class="sig-name">{{ $primaryProctor?->teacher?->full_name ?? '____________________' }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
