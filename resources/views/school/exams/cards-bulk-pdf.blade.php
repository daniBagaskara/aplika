@php
    use App\Support\IndonesianFormat;
    $city = $school->resolvedCity();
    $sigUri = $school->signatureBase64DataUri();
    $stampUri = $school->stampBase64DataUri();
    $chunks = $cards->chunk(2);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kartu Ujian Massal — {{ $event->title }}</title>
    <style>
        @page { margin: 7mm 10mm; size: A4 portrait; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 7.8px; color: #0F172A; line-height: 1.3; margin: 0; }
        .page-break { page-break-after: always; }
        .card-slot { margin-bottom: 5.5mm; page-break-inside: avoid; }
        .cut-frame { border: 0.9px dashed #94A3B8; padding: 4px; }
        .card-shell { border: 0.9px solid #CBD5E1; background: #FFFFFF; }
        .top-rail { width: 100%; border-collapse: collapse; }
        .top-rail td { height: 4px; padding: 0; font-size: 0; line-height: 0; }
        .card-inner { padding: 6px 10px 7px; }

        .mini-head { width: 100%; border-collapse: collapse; border-bottom: 1.6px solid #0B1F3A; padding-bottom: 4px; margin-bottom: 5px; }
        .mini-logo { width: 28px; height: 28px; object-fit: contain; display: block; }
        .school-name { font-size: 9.8px; font-weight: bold; color: #0B1F3A; text-transform: uppercase; line-height: 1.15; }
        .school-sub { font-size: 6.9px; color: #64748B; }
        .card-badge { background: #0B1F3A; color: #FFFFFF; padding: 2.5px 8px; font-size: 6.9px; font-weight: bold; letter-spacing: 0.5px; text-transform: uppercase; text-align: center; }
        .card-badge span { display: block; color: #5EEAD4; font-size: 6.2px; margin-top: 0.5px; }

        .participant-box { border-left: 3px solid #0D9488; background: #F1F5F9; padding: 3.5px 8px; margin-bottom: 4px; }
        .ps-lbl { font-size: 6.1px; text-transform: uppercase; letter-spacing: 0.6px; color: #64748B; font-weight: bold; }
        .ps-num { font-size: 10.6px; font-weight: bold; color: #0B1F3A; letter-spacing: 0.4px; }

        table.meta { width: 100%; border-collapse: collapse; font-size: 7.4px; }
        table.meta td { padding: 1.5px 2px; border-bottom: 0.4px solid #F1F5F9; vertical-align: top; }
        table.meta .lbl { width: 24%; color: #64748B; }
        table.meta .sep { width: 2%; color: #94A3B8; }
        table.meta .val { font-weight: bold; color: #0B1F3A; }

        .photo-box { width: 56px; height: 74px; border: 0.9px dashed #94A3B8; background: #F8FAFC; text-align: center; margin-left: auto; overflow: hidden; }
        .photo-box-filled { border: 0.9px solid #CBD5E1; background: #FFFFFF; }
        .photo-inner { padding-top: 24px; font-size: 6.1px; color: #64748B; line-height: 1.25; }

        .sched-title { font-size: 6.4px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.6px; color: #0B1F3A; margin: 5px 0 2px; border-bottom: 1px solid #0D9488; display: inline-block; padding-bottom: 1px; }
        table.sched-wrap { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
        table.sched-wrap > tbody > tr > td { vertical-align: top; padding: 0; }
        table.sched { width: 100%; border-collapse: collapse; font-size: 6.3px; }
        table.sched th { background: #F1F5F9; color: #334155; padding: 2px 3px; border-top: 0.6px solid #CBD5E1; border-bottom: 0.9px solid #0B1F3A; text-align: left; text-transform: uppercase; font-size: 5.9px; }
        table.sched td { padding: 1.8px 3px; border-bottom: 0.4px solid #E2E8F0; vertical-align: top; }

        .rules-strip { border-left: 2.2px solid #0B1F3A; background: #F8FAFC; padding: 3px 6px; font-size: 6.3px; color: #475569; margin: 3px 0 4px; }
        table.sig { width: 100%; border-collapse: collapse; font-size: 7px; color: #334155; }
        .sig-space { height: 26px; position: relative; width: 118px; margin: 1px auto; }
        .sig-name { font-weight: bold; color: #0B1F3A; border-top: 0.7px solid #94A3B8; display: inline-block; padding-top: 1.5px; min-width: 108px; }
        .cut-note { text-align: right; font-size: 6.1px; color: #94A3B8; margin-top: 2px; }
    </style>
</head>
<body>
@forelse($chunks as $chunkIdx => $pair)
    <div class="{{ $chunkIdx < $chunks->count() - 1 ? 'page-break' : '' }}">
        @foreach($pair as $item)
            @php
                $card = $item['card'];
                $student = $card->student;
                $photoUri = $item['photoDataUri'];
                $studentSchedules = ($item['schedules'] ?? collect())->take(12);
                $useTwoColSched = $studentSchedules->count() > 5;
                $splitAt = $useTwoColSched ? (int) ceil($studentSchedules->count() / 2) : $studentSchedules->count();
                $leftSched = $studentSchedules->slice(0, $splitAt)->values();
                $rightSched = $useTwoColSched ? $studentSchedules->slice($splitAt)->values() : collect();
                $sessionLabel = $card->session ? $card->session->displayLabel() : '-';
                $roomLabel = $card->examRoom?->name ?? $card->room ?? '-';
            @endphp
            <div class="card-slot">
                <div class="cut-frame">
                    <div class="card-shell">
                        <table class="top-rail">
                            <tr>
                                <td style="width: 68%; background: #0B1F3A;">&nbsp;</td>
                                <td style="width: 32%; background: #0D9488;">&nbsp;</td>
                            </tr>
                        </table>
                        <div class="card-inner">
                            <table class="mini-head">
                                <tr>
                                    @if(! empty($logoDataUri))
                                        <td style="width: 34px; vertical-align: middle;">
                                            <img src="{{ $logoDataUri }}" alt="Logo" class="mini-logo">
                                        </td>
                                    @endif
                                    <td style="vertical-align: middle; padding-right: 6px;">
                                        <div class="school-name">{{ $school->name }}</div>
                                        <div class="school-sub">{{ $event->title }} &middot; {{ $event->academicTerm?->label }}</div>
                                    </td>
                                    <td style="width: 108px; vertical-align: middle; text-align: right;">
                                        <div class="card-badge">
                                            KARTU PESERTA
                                            <span>{{ $event->typeLabel() }}</span>
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            <table style="width: 100%; border-collapse: collapse;">
                                <tr>
                                    <td style="vertical-align: top; padding-right: 8px;">
                                        <div class="participant-box">
                                            <div class="ps-lbl">Nomor Peserta Ujian</div>
                                            <div class="ps-num">{{ $card->participant_number }}</div>
                                        </div>
                                        <table class="meta">
                                            <tr><td class="lbl">Nama / Kelas</td><td class="sep">:</td><td class="val">{{ strtoupper($student?->full_name ?? '-') }} &nbsp;({{ $student?->academicClass?->name ?? '-' }})</td></tr>
                                            <tr><td class="lbl">NIS / NISN</td><td class="sep">:</td><td class="val">{{ $student?->nis ?? '-' }} / {{ $student?->nisn ?? '-' }}</td></tr>
                                            <tr><td class="lbl">Sesi Ujian</td><td class="sep">:</td><td class="val" style="color: #0D9488;">{{ $sessionLabel }}</td></tr>
                                            <tr><td class="lbl">Ruang / Kursi</td><td class="sep">:</td><td class="val">{{ $roomLabel }} &middot; Kursi {{ $card->seat_number ?? '-' }}</td></tr>
                                        </table>
                                    </td>
                                    <td style="width: 62px; vertical-align: top; text-align: right;">
                                        <div class="photo-box {{ ! empty($photoUri) ? 'photo-box-filled' : '' }}">
                                            @if(! empty($photoUri))
                                                <img src="{{ $photoUri }}" alt="Foto" style="width: 56px; height: 74px; object-fit: cover; display: block;">
                                            @else
                                                <div class="photo-inner"><strong>PAS FOTO</strong><br>3 &times; 4 cm</div>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            @if($studentSchedules->isNotEmpty())
                                <div class="sched-title">Jadwal Ujian</div>
                                <table class="sched-wrap">
                                    <tr>
                                        <td style="width: {{ $useTwoColSched ? '49%' : '100%' }};">
                                            <table class="sched">
                                                <thead>
                                                <tr>
                                                    <th style="width: 24%;">Tanggal</th>
                                                    <th style="width: 26%;">Waktu</th>
                                                    <th>Mata Pelajaran</th>
                                                </tr>
                                                </thead>
                                                <tbody>
                                                @foreach($leftSched as $sch)
                                                    <tr>
                                                        <td>{{ $sch->exam_date->format('d/m/Y') }}</td>
                                                        <td>{{ $sch->start_time }}–{{ $sch->end_time }}</td>
                                                        <td><strong>{{ $sch->subject?->name }}</strong></td>
                                                    </tr>
                                                @endforeach
                                                </tbody>
                                            </table>
                                        </td>
                                        @if($useTwoColSched)
                                            <td style="width: 2%;"></td>
                                            <td style="width: 49%;">
                                                <table class="sched">
                                                    <thead>
                                                    <tr>
                                                        <th style="width: 24%;">Tanggal</th>
                                                        <th style="width: 26%;">Waktu</th>
                                                        <th>Mata Pelajaran</th>
                                                    </tr>
                                                    </thead>
                                                    <tbody>
                                                    @foreach($rightSched as $sch)
                                                        <tr>
                                                            <td>{{ $sch->exam_date->format('d/m/Y') }}</td>
                                                            <td>{{ $sch->start_time }}–{{ $sch->end_time }}</td>
                                                            <td><strong>{{ $sch->subject?->name }}</strong></td>
                                                        </tr>
                                                    @endforeach
                                                    </tbody>
                                                </table>
                                            </td>
                                        @endif
                                    </tr>
                                </table>
                            @endif

                            <div class="rules-strip">
                                Hadir 15 menit sebelum ujian &middot; Bawa kartu &amp; alat tulis pribadi &middot; Dilarang membawa HP/catatan tanpa izin.
                                @if($event->card_note)
                                    <strong> {{ $event->card_note }}</strong>
                                @endif
                            </div>

                            <table class="sig">
                                <tr>
                                    <td style="width: 56%; vertical-align: bottom; font-size: 6.6px; color: #64748B;">
                                        Pelaksanaan: {{ IndonesianFormat::date($event->start_date) }} &ndash; {{ IndonesianFormat::date($event->end_date) }}<br>
                                        Status: <strong style="color: #047857;">Peserta Sah &middot; Terverifikasi</strong>
                                    </td>
                                    <td style="width: 44%; text-align: center;">
                                        <div>{{ $city ? $city.', ' : '' }}{{ IndonesianFormat::date($card->issued_at ?? now()) }}</div>
                                        <div>{{ $school->signatory_title ?: 'Kepala Sekolah' }},</div>
                                        <div class="sig-space">
                                            @if($stampUri)
                                                <img src="{{ $stampUri }}" alt="Stempel" style="position: absolute; left: 2px; top: -5px; width: 34px; height: 34px; opacity: 0.72;">
                                            @endif
                                            @if($sigUri)
                                                <img src="{{ $sigUri }}" alt="TTD" style="position: absolute; left: 18px; top: 1px; max-width: 82px; max-height: 26px;">
                                            @endif
                                        </div>
                                        <div><span class="sig-name">{{ $school->signatory_name ?: '........................' }}</span></div>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    <div class="cut-note">&#9986; Gunting mengikuti garis putus-putus</div>
                </div>
            </div>
        @endforeach
    </div>
@empty
    <p style="text-align: center; padding: 40px; color: #64748B;">Belum ada kartu peserta ujian yang sesuai filter.</p>
@endforelse
</body>
</html>
