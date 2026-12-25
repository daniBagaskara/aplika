@php
    use App\Support\IndonesianFormat;
    $city = $school->resolvedCity();
    $issuedDate = IndonesianFormat::date($card->issued_at ?? now());
    $refHash = strtoupper(substr(hash('sha256', $card->id.'|'.$card->participant_number.'|'.$school->id), 0, 12));
    $sigUri = $school->signatureBase64DataUri();
    $stampUri = $school->stampBase64DataUri();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kartu Peserta Ujian — {{ $student->full_name }}</title>
    <style>
        @page { margin: 13mm 14mm; size: A4 portrait; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.2px; color: #0F172A; line-height: 1.42; margin: 0; }
        .cut-frame { border: 1.2px dashed #94A3B8; padding: 10px; }
        .card-shell { border: 1px solid #CBD5E1; background: #FFFFFF; overflow: hidden; }
        .top-rail { width: 100%; border-collapse: collapse; }
        .top-rail td { height: 6px; padding: 0; font-size: 0; line-height: 0; }
        .card-inner { padding: 12px 16px 14px; }

        .banner { width: 100%; border-collapse: collapse; background: #0B1F3A; color: #FFFFFF; margin: 10px 0 12px; }
        .banner td { padding: 9px 14px; vertical-align: middle; }
        .b-title { font-size: 11.5px; font-weight: bold; letter-spacing: 0.6px; text-transform: uppercase; }
        .b-sub { font-size: 8px; color: #CBD5E1; margin-top: 2px; }
        .b-badge {
            display: inline-block; background: #0D9488; color: #FFFFFF;
            padding: 3px 10px; font-size: 7.4px; font-weight: bold; letter-spacing: 0.8px; text-transform: uppercase;
        }

        .top-grid { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .top-grid td { vertical-align: top; }
        .participant-box {
            border-left: 3.5px solid #0D9488; background: #F1F5F9; padding: 7px 11px; margin-bottom: 8px;
        }
        .ps-lbl { font-size: 7.3px; text-transform: uppercase; letter-spacing: 0.8px; color: #64748B; font-weight: bold; }
        .ps-num { font-size: 14px; font-weight: bold; color: #0B1F3A; letter-spacing: 0.7px; }

        .meta { width: 100%; border-collapse: collapse; font-size: 9px; }
        .meta td { padding: 3.5px 2px; border-bottom: 0.5px solid #F1F5F9; vertical-align: top; }
        .meta .lbl { width: 29%; color: #64748B; }
        .meta .sep { width: 2%; color: #94A3B8; }
        .meta .val { font-weight: bold; color: #0B1F3A; }

        .photo-box { width: 86px; height: 114px; border: 1px dashed #94A3B8; background: #F8FAFC; text-align: center; margin-left: auto; overflow: hidden; }
        .photo-box-filled { border: 1px solid #CBD5E1; background: #FFFFFF; }
        .photo-box-inner { padding-top: 40px; font-size: 7.6px; color: #64748B; line-height: 1.35; }

        .section-kicker {
            font-size: 7.5px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.9px;
            color: #64748B; margin: 10px 0 5px; border-bottom: 1.5px solid #0D9488; display: inline-block; padding-bottom: 2px;
        }
        table.sched { width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: 8.6px; }
        table.sched th {
            background: #F1F5F9; color: #334155; font-size: 7.4px; text-transform: uppercase; letter-spacing: 0.5px;
            padding: 6px 8px; border-top: 0.8px solid #CBD5E1; border-bottom: 1.2px solid #0B1F3A; text-align: left;
        }
        table.sched td { padding: 6px 8px; border-bottom: 0.6px solid #E2E8F0; }

        .rules { border-left: 3px solid #0B1F3A; background: #F8FAFC; padding: 8px 12px; font-size: 8.1px; color: #334155; margin-bottom: 12px; }
        .rules ol { margin: 4px 0 0 15px; padding: 0; }
        .rules li { margin-bottom: 2px; }

        table.sig { width: 100%; border-collapse: collapse; margin-top: 8px; page-break-inside: avoid; }
        table.sig td { vertical-align: top; font-size: 8.8px; color: #334155; }
        .verify-box {
            background: #F8FAFC; border: 0.8px solid #E2E8F0; padding: 7px 10px;
            font-size: 7.6px; color: #475569; line-height: 1.5; display: inline-block;
        }
        .sig-space { height: 48px; position: relative; margin: 3px auto; width: 155px; }
        .sig-name { font-weight: bold; color: #0B1F3A; border-top: 1px solid #94A3B8; display: inline-block; padding-top: 3px; min-width: 135px; }
        .cut-note { text-align: right; font-size: 7.4px; color: #94A3B8; margin-top: 5px; }
    </style>
</head>
<body>
<div class="cut-frame">
    <div class="card-shell">
        <table class="top-rail">
            <tr>
                <td style="width: 68%; background: #0B1F3A;">&nbsp;</td>
                <td style="width: 32%; background: #0D9488;">&nbsp;</td>
            </tr>
        </table>
        <div class="card-inner">
            @include('pdf.partials.kop-surat', [
                'school' => $school,
                'logoDataUri' => $logoDataUri,
                'showLogo' => true,
                'compact' => true,
            ])

            <table class="banner">
                <tr>
                    <td>
                        <div class="b-title">Kartu Peserta {{ strtoupper($event->title) }}</div>
                        <div class="b-sub">
                            {{ $event->typeLabel() }} &middot; {{ $event->academicTerm?->label }}
                            &middot; {{ IndonesianFormat::date($event->start_date) }} – {{ IndonesianFormat::date($event->end_date) }}
                        </div>
                    </td>
                    <td style="width: 110px; text-align: right;">
                        <span class="b-badge">PESERTA SAH</span>
                    </td>
                </tr>
            </table>

            <table class="top-grid">
                <tr>
                    <td style="padding-right: 14px;">
                        <div class="participant-box">
                            <div class="ps-lbl">Nomor Peserta Ujian</div>
                            <div class="ps-num">{{ $card->participant_number }}</div>
                        </div>

                        <table class="meta">
                            <tr><td class="lbl">Nama Lengkap</td><td class="sep">:</td><td class="val">{{ strtoupper($student->full_name) }}</td></tr>
                            <tr><td class="lbl">NIS / NISN</td><td class="sep">:</td><td class="val">{{ $student->nis }} / {{ $student->nisn ?? '-' }}</td></tr>
                            <tr><td class="lbl">Kelas / Angkatan</td><td class="sep">:</td><td class="val">{{ $student->academicClass?->name ?? '-' }}{{ $student->cohort_year ? ' ('.$student->cohort_year.')' : '' }}</td></tr>
                            @if($card->session)
                                <tr><td class="lbl">Sesi / Waktu</td><td class="sep">:</td><td class="val" style="color: #0D9488;">{{ $card->session->displayLabel() }}</td></tr>
                            @endif
                            <tr><td class="lbl">Ruang / No. Kursi</td><td class="sep">:</td><td class="val">{{ $card->examRoom?->name ?? $card->room ?? '-' }} &middot; Kursi {{ $card->seat_number ?? '-' }}</td></tr>
                            <tr><td class="lbl">Status Administrasi</td><td class="sep">:</td><td class="val" style="color: #047857;">Terverifikasi &middot; Memenuhi Syarat</td></tr>
                        </table>
                    </td>
                    <td style="width: 96px; text-align: right;">
                        <div class="photo-box {{ ! empty($studentPhotoDataUri) ? 'photo-box-filled' : '' }}">
                            @if(! empty($studentPhotoDataUri))
                                <img src="{{ $studentPhotoDataUri }}" alt="Pas Foto {{ $student->full_name }}" style="width: 86px; height: 114px; object-fit: cover; display: block;">
                            @else
                                <div class="photo-box-inner">
                                    <strong>PAS FOTO</strong><br>
                                    3 &times; 4 cm<br>
                                    <span style="font-size: 6.8px;">(tempel di sini)</span>
                                </div>
                            @endif
                        </div>
                    </td>
                </tr>
            </table>

            @if($schedules->isNotEmpty())
                <div class="section-kicker">Jadwal Ujian Peserta</div>
                <table class="sched">
                    <thead>
                    <tr>
                        <th style="width: 28px; text-align: center;">No</th>
                        <th style="width: 24%;">Hari / Tanggal</th>
                        <th style="width: 17%; text-align: center;">Waktu</th>
                        <th>Mata Pelajaran</th>
                        <th style="width: 15%;">Ruang</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($schedules as $idx => $sch)
                        <tr>
                            <td style="text-align: center; color: #64748B;">{{ sprintf('%02d', $idx + 1) }}</td>
                            <td>{{ IndonesianFormat::date($sch->exam_date) }}</td>
                            <td style="text-align: center;">{{ $sch->start_time }} – {{ $sch->end_time }}</td>
                            <td><strong style="color: #0B1F3A;">{{ $sch->subject?->name }}</strong></td>
                            <td>{{ $sch->room ?? $card->room ?? '-' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif

            <div class="rules">
                <strong style="color: #0B1F3A; text-transform: uppercase; letter-spacing: 0.4px; font-size: 7.7px;">Tata Tertib Peserta Ujian</strong>
                <ol>
                    <li>Hadir di ruang ujian paling lambat <strong>15 menit</strong> sebelum ujian dimulai.</li>
                    <li>Wajib membawa <strong>Kartu Peserta Ujian</strong> ini beserta alat tulis pribadi.</li>
                    <li>Dilarang membawa telepon genggam, catatan, atau alat elektronik tanpa izin pengawas.</li>
                    <li>Mengenakan seragam sekolah resmi lengkap dan rapi sesuai ketentuan sekolah.</li>
                    <li>Mengisi daftar hadir serta mematuhi seluruh instruksi pengawas ruang ujian.</li>
                </ol>
                @if($event->card_note)
                    <div style="margin-top: 4px; color: #0B1F3A;"><strong>Catatan Panitia:</strong> {{ $event->card_note }}</div>
                @endif
            </div>

            <table class="sig">
                <tr>
                    <td style="width: 55%; vertical-align: bottom;">
                        <div class="verify-box">
                            <strong style="color: #0B1F3A;">Verifikasi Kartu</strong><br>
                            Kode Ref: <strong>{{ $refHash }}</strong><br>
                            Dicetak: {{ IndonesianFormat::dateTime(now()) }}
                        </div>
                    </td>
                    <td style="width: 45%; text-align: center;">
                        <div>{{ $city ? $city.', ' : '' }}{{ $issuedDate }}</div>
                        <div>{{ $school->signatory_title ?: 'Kepala Sekolah' }},</div>
                        <div class="sig-space">
                            @if($stampUri)
                                <img src="{{ $stampUri }}" alt="Stempel" style="position: absolute; left: 4px; top: -4px; width: 52px; height: 52px; opacity: 0.72;">
                            @endif
                            @if($sigUri)
                                <img src="{{ $sigUri }}" alt="TTD" style="position: absolute; left: 26px; top: 4px; max-width: 105px; max-height: 44px;">
                            @endif
                        </div>
                        <div><span class="sig-name">{{ $school->signatory_name ?: '........................' }}</span></div>
                        @if($school->signatory_nip)
                            <div style="font-size: 7.6px; color: #64748B; margin-top: 2px;">NIP/NIY. {{ $school->signatory_nip }}</div>
                        @endif
                    </td>
                </tr>
            </table>
        </div>
    </div>
    <div class="cut-note">&#9986; Gunting mengikuti garis putus-putus dan bawa saat mengikuti ujian.</div>
</div>
</body>
</html>
