@php
    use App\Support\IndonesianFormat;

    $isK13 = $template->curriculum === 'k13';
    $city = $school->resolvedCity();
    $issuedDate = IndonesianFormat::date($reportCard->published_at ?? now());
    $att = $reportCard->attendance_snapshot_json ?? ['sick' => 0, 'permission' => 0, 'absent' => 0];
    $totalAbsent = (int) ($att['sick'] ?? 0) + (int) ($att['permission'] ?? 0) + (int) ($att['absent'] ?? 0);
    $extras = is_array($reportCard->extracurricular_json) ? $reportCard->extracurricular_json : [];
    $isClassic = $template->layout_style === 'classic';
    $primaryHex = $template->layout_style === 'minimal' ? '#0F172A' : '#0B1F3A';
    $accentHex = $reportCard->isPublished() ? '#0D9488' : '#D97706';
    $phase = match ((string) ($academicClass?->level ?? '')) {
        '1', '2' => 'A',
        '3', '4' => 'B',
        '5', '6' => 'C',
        '7', '8', '9' => 'D',
        '10' => 'E',
        '11', '12' => 'F',
        default => '-',
    };
    $bodyFont = $isClassic ? 'DejaVu Serif, serif' : 'DejaVu Sans, sans-serif';
    $avgScore = $reportCard->average_score !== null ? (float) $reportCard->average_score : null;
    $avgPredicate = $avgScore !== null ? $template->predicateFor($avgScore) : '-';

    $securityBgUri = $security['securityBgUri'] ?? null;
    $qrDataUri = $security['qrDataUri'] ?? null;
    $refHash = $security['verifyCode'] ?? strtoupper(substr(hash('sha256', $reportCard->id.'|'.$student->nis), 0, 12));
    $microtext = $security['microtext'] ?? '';

    $predicateColors = fn (?string $pred): array => match (strtoupper((string) $pred)) {
        'A' => ['bg' => '#ECFDF5', 'text' => '#047857', 'border' => '#6EE7B7'],
        'B' => ['bg' => '#EFF6FF', 'text' => '#1D4ED8', 'border' => '#BFDBFE'],
        'C' => ['bg' => '#FFFBEB', 'text' => '#B45309', 'border' => '#FCD34D'],
        'D' => ['bg' => '#FEF2F2', 'text' => '#B91C1C', 'border' => '#FECACA'],
        default => ['bg' => '#F1F5F9', 'text' => '#475569', 'border' => '#CBD5E1'],
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rapor — {{ $student->full_name }}</title>
    <style>
        @page { margin: 0 0 20mm 0; size: A4 portrait; }
        body { font-family: {{ $bodyFont }}; font-size: 9px; color: #0F172A; line-height: 1.4; margin: 0; padding: 0; }
        .security-bg { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -10; }
        .top-rail { width: 100%; border-collapse: collapse; }
        .top-rail td { height: 7px; padding: 0; font-size: 0; line-height: 0; }
        .page-pad { padding: 11mm 14mm 8mm 14mm; position: relative; }

        .watermark {
            position: fixed; top: 43%; left: 20%; font-size: 74px; font-weight: bold;
            letter-spacing: 12px; color: #D97706; opacity: 0.065; transform: rotate(-24deg); z-index: -5;
        }

        /* Heading */
        .doc-heading { width: 100%; border-collapse: collapse; margin: 8px 0 10px; }
        .doc-title { font-size: 13.5px; font-weight: bold; letter-spacing: 0.6px; text-transform: uppercase; color: {{ $primaryHex }}; }
        .doc-sub { font-size: 8.4px; color: #475569; margin-top: 2px; }
        .status-badge {
            display: inline-block; padding: 3.5px 11px; border-radius: 999px;
            background: {{ $reportCard->isPublished() ? '#ECFDF5' : '#FFFBEB' }};
            border: 1px solid {{ $reportCard->isPublished() ? '#6EE7B7' : '#FCD34D' }};
            color: {{ $reportCard->isPublished() ? '#047857' : '#B45309' }};
            font-size: 7.4px; font-weight: bold; letter-spacing: 0.7px; text-transform: uppercase;
        }

        /* Student Identity Banner */
        .ident-card {
            width: 100%; border-collapse: collapse; background: #F8FAFC;
            border: 0.9px solid #CBD5E1; border-left: 3.5px solid {{ $primaryHex }};
            margin-bottom: 10px;
        }
        .ident-card td { padding: 8px 10px; vertical-align: middle; }
        table.ident-kv { width: 100%; border-collapse: collapse; font-size: 8.6px; }
        table.ident-kv td { padding: 2px 3px; vertical-align: top; }
        table.ident-kv .k { color: #64748B; width: 22%; white-space: nowrap; }
        table.ident-kv .s { width: 2%; color: #94A3B8; }
        table.ident-kv .v { color: #0B1F3A; font-weight: bold; width: 28%; }
        .stu-photo { width: 52px; height: 69px; object-fit: cover; border: 1px solid #CBD5E1; background: #FFFFFF; display: block; margin-left: auto; }

        /* Executive Summary Strip */
        table.kpi-strip { width: 100%; border-collapse: collapse; background: {{ $primaryHex }}; color: #FFFFFF; margin-bottom: 12px; }
        table.kpi-strip td { padding: 8px 11px; vertical-align: middle; border-left: 1px solid #1E3A5F; text-align: center; }
        table.kpi-strip td:first-child { border-left: none; }
        .kpi-lbl { font-size: 6.7px; text-transform: uppercase; letter-spacing: 0.8px; color: #94A3B8; font-weight: bold; }
        .kpi-val { font-size: 13px; font-weight: bold; color: #FFFFFF; margin-top: 1px; }
        .kpi-accent { color: #5EEAD4; }

        /* Section Titles */
        .section-kicker {
            font-size: 8.2px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.7px;
            color: {{ $primaryHex }}; margin: 10px 0 5px; border-bottom: 1.5px solid #0D9488;
            display: inline-block; padding-bottom: 2px;
        }

        /* Editorial Grade Table */
        table.grades { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        table.grades th {
            background: #F1F5F9; color: #334155; font-size: 7.4px; font-weight: bold;
            text-transform: uppercase; letter-spacing: 0.4px; padding: 6.5px 6px;
            border-top: 1px solid #CBD5E1; border-bottom: 1.5px solid {{ $primaryHex }};
            text-align: center; vertical-align: middle;
        }
        table.grades td {
            padding: 5.5px 6px; border-bottom: 0.6px solid #E2E8F0; vertical-align: top; font-size: 8.5px;
        }
        table.grades tr.zebra td { background: #F8FAFC; }
        table.grades tr.summary td {
            background: #EFF6FF; border-top: 1.2px solid {{ $primaryHex }};
            border-bottom: 1.6px solid {{ $accentHex }}; font-weight: bold; color: {{ $primaryHex }};
        }
        .pred-pill {
            display: inline-block; padding: 1.5px 6px; border-radius: 999px;
            font-size: 7.5px; font-weight: bold; border: 0.7px solid;
        }
        .num { text-align: center; }
        .muted { color: #64748B; font-size: 7.5px; }

        /* Bottom Info Grid */
        table.grid-2 { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.grid-2 > tbody > tr > td { vertical-align: top; padding: 0; }
        table.att-table { width: 100%; border-collapse: collapse; font-size: 8.4px; }
        table.att-table td { padding: 4.5px 8px; border-bottom: 0.6px solid #E2E8F0; background: #FFFFFF; }
        .note-card {
            border-left: 3px solid #0D9488; background: #F8FAFC; border-top: 0.6px solid #E2E8F0;
            border-right: 0.6px solid #E2E8F0; border-bottom: 0.6px solid #E2E8F0;
            padding: 8px 11px; min-height: 46px; font-size: 8.5px; color: #334155; line-height: 1.48;
        }

        .scale-strip {
            margin-top: 9px; padding: 5px 9px; background: #F8FAFC; border: 0.6px dashed #CBD5E1;
            font-size: 7.4px; color: #475569;
        }

        /* Signatures + Verification */
        table.signatures { width: 100%; border-collapse: collapse; margin-top: 14px; page-break-inside: avoid; }
        table.signatures td { text-align: center; vertical-align: top; font-size: 8.6px; padding: 0 6px; color: #334155; }
        .sig-space { height: 50px; position: relative; margin: 3px auto; width: 145px; }
        .sig-line { font-weight: bold; color: {{ $primaryHex }}; border-top: 0.9px solid #64748B; display: inline-block; padding-top: 3px; min-width: 128px; font-size: 8.6px; }
        .sig-meta { font-size: 7.5px; color: #64748B; margin-top: 1px; }

        .qr-strip {
            margin-top: 10px; border: 0.7px solid #CBD5E1; background: #F8FAFC;
            padding: 6px 10px; page-break-inside: avoid;
        }

        .microtext-strip {
            position: fixed; bottom: 28px; left: 14mm; right: 14mm; font-size: 4.8px;
            letter-spacing: 0.6px; color: #94A3B8; text-align: center; overflow: hidden;
            white-space: nowrap; border-top: 0.5px dashed #CBD5E1; padding-top: 2px;
        }
        .page-footer {
            position: fixed; bottom: 0; left: 0; right: 0; padding: 7px 14mm 8px 14mm;
            background: #F8FAFC; border-top: 1px solid #E2E8F0; font-size: 7.2px; color: #64748B;
        }
        .page-footer table { width: 100%; border-collapse: collapse; }
    </style>
</head>
<body>
    @if($securityBgUri)
        <img src="{{ $securityBgUri }}" alt="" class="security-bg">
    @endif
    @unless($reportCard->isPublished())
        <div class="watermark">DRAFT</div>
    @endunless

    <table class="top-rail">
        <tr>
            <td style="width: 68%; background: {{ $primaryHex }};">&nbsp;</td>
            <td style="width: 32%; background: {{ $accentHex }};">&nbsp;</td>
        </tr>
    </table>

    <div class="page-pad">
        @include('pdf.partials.kop-surat', [
            'school' => $school,
            'logoDataUri' => $logoDataUri,
            'secondaryLogoDataUri' => $secondaryLogoDataUri ?? null,
            'showLogo' => $template->show_school_logo,
            'compact' => true,
        ])

        <table class="doc-heading">
            <tr>
                <td>
                    <div class="doc-title">{{ $template->header_text ?: 'LAPORAN HASIL BELAJAR' }}</div>
                    <div class="doc-sub">{{ $template->curriculumLabel() }} &middot; Tahun Ajaran {{ $term->academic_year }} &middot; Semester {{ $term->semesterLabel() }}</div>
                </td>
                <td style="text-align: right; vertical-align: middle;">
                    <span class="status-badge">{{ $reportCard->isPublished() ? 'Resmi · Terbit' : 'Draft' }}</span>
                </td>
            </tr>
        </table>

        <!-- Student Identity Card -->
        <table class="ident-card">
            <tr>
                <td>
                    <table class="ident-kv">
                        <tr>
                            <td class="k">Nama Peserta Didik</td><td class="s">:</td><td class="v">{{ strtoupper($student->full_name) }}</td>
                            <td class="k">Kelas / Fase</td><td class="s">:</td><td class="v">{{ $academicClass?->name ?? '-' }}{{ ! $isK13 && $phase !== '-' ? ' / Fase '.$phase : '' }}</td>
                        </tr>
                        <tr>
                            <td class="k">NIS / NISN</td><td class="s">:</td><td class="v">{{ $student->nis }} / {{ $student->nisn ?? '-' }}</td>
                            <td class="k">Semester</td><td class="s">:</td><td class="v">{{ $term->semesterLabel() }}</td>
                        </tr>
                        <tr>
                            <td class="k">Nama Sekolah</td><td class="s">:</td><td class="v">{{ $school->name }}</td>
                            <td class="k">Tahun Ajaran</td><td class="s">:</td><td class="v">{{ $term->academic_year }}</td>
                        </tr>
                    </table>
                </td>
                @if(! empty($studentPhotoDataUri))
                    <td style="width: 64px; text-align: right;">
                        <img src="{{ $studentPhotoDataUri }}" alt="Foto" class="stu-photo">
                    </td>
                @endif
            </tr>
        </table>

        <!-- Executive Summary KPI Strip -->
        <table class="kpi-strip">
            <tr>
                <td style="width: 26%;">
                    <div class="kpi-lbl">Rata-Rata Nilai</div>
                    <div class="kpi-val kpi-accent">{{ $avgScore !== null ? number_format($avgScore, 1) : '-' }}</div>
                </td>
                <td style="width: 24%;">
                    <div class="kpi-lbl">Predikat Umum</div>
                    <div class="kpi-val">{{ $avgPredicate ?: '-' }}</div>
                </td>
                <td style="width: 26%;">
                    <div class="kpi-lbl">{{ $template->show_ranking ? 'Peringkat Kelas' : 'Jumlah Mapel' }}</div>
                    <div class="kpi-val">
                        @if($template->show_ranking && $reportCard->class_rank)
                            #{{ $reportCard->class_rank }}
                        @else
                            {{ $grades->count() }} Mapel
                        @endif
                    </div>
                </td>
                <td style="width: 24%;">
                    <div class="kpi-lbl">Total Absen</div>
                    <div class="kpi-val">{{ $totalAbsent }} Hari</div>
                </td>
            </tr>
        </table>

        <div class="section-kicker">A. {{ $isK13 ? 'Pengetahuan dan Keterampilan' : 'Nilai Intrakurikuler' }}</div>
        <table class="grades">
            <thead>
            @if($isK13)
                <tr>
                    <th rowspan="2" style="width: 26px;">No</th>
                    <th rowspan="2" style="width: 25%; text-align: left;">Mata Pelajaran</th>
                    <th rowspan="2" style="width: 34px;">KKM</th>
                    <th colspan="2" style="width: 14%;">Pengetahuan</th>
                    <th colspan="2" style="width: 14%;">Keterampilan</th>
                    <th rowspan="2" style="text-align: left;">Deskripsi Kompetensi</th>
                </tr>
                <tr>
                    <th style="width: 36px;">Nilai</th>
                    <th style="width: 32px;">Pred</th>
                    <th style="width: 36px;">Nilai</th>
                    <th style="width: 32px;">Pred</th>
                </tr>
            @else
                <tr>
                    <th style="width: 28px;">No</th>
                    <th style="width: 28%; text-align: left;">Mata Pelajaran</th>
                    <th style="width: 52px;">Nilai Akhir</th>
                    <th style="width: 48px;">Predikat</th>
                    <th style="text-align: left;">Capaian Kompetensi</th>
                </tr>
            @endif
            </thead>
            <tbody>
            @forelse($grades as $i => $g)
                @php
                    $skillPred = $g->skill_score !== null ? $template->predicateFor((float) $g->skill_score) : null;
                    $pc = $predicateColors($g->predicate);
                    $spc = $predicateColors($skillPred);
                @endphp
                <tr class="{{ $i % 2 === 1 ? 'zebra' : '' }}">
                    <td class="num" style="color: #64748B;">{{ sprintf('%02d', $i + 1) }}</td>
                    <td>
                        <strong style="color: #0B1F3A;">{{ $g->subject?->name }}</strong>
                        @if($g->subject?->category && $g->subject->category !== 'wajib')
                            <div class="muted">{{ $g->subject->categoryLabel() }}</div>
                        @endif
                    </td>
                    @if($isK13)
                        <td class="num" style="color: #64748B;">{{ number_format((float) ($g->subject?->kkm ?? 75), 0) }}</td>
                        <td class="num"><strong>{{ $g->final_numeric !== null ? number_format((float) $g->final_numeric, 0) : '-' }}</strong></td>
                        <td class="num"><span class="pred-pill" style="background: {{ $pc['bg'] }}; color: {{ $pc['text'] }}; border-color: {{ $pc['border'] }};">{{ $g->predicate ?? '-' }}</span></td>
                        <td class="num">{{ $g->skill_score !== null ? number_format((float) $g->skill_score, 0) : '-' }}</td>
                        <td class="num">@if($skillPred)<span class="pred-pill" style="background: {{ $spc['bg'] }}; color: {{ $spc['text'] }}; border-color: {{ $spc['border'] }};">{{ $skillPred }}</span>@else - @endif</td>
                        <td>{{ $g->competency_note ?: 'Menunjukkan penguasaan kompetensi dasar dengan baik.' }}</td>
                    @else
                        <td class="num"><strong style="font-size: 9.2px; color: #0B1F3A;">{{ $g->final_numeric !== null ? number_format((float) $g->final_numeric, 0) : '-' }}</strong></td>
                        <td class="num"><span class="pred-pill" style="background: {{ $pc['bg'] }}; color: {{ $pc['text'] }}; border-color: {{ $pc['border'] }};">{{ $g->predicate ?? '-' }}</span></td>
                        <td>{{ $g->competency_note ?: 'Mencapai tujuan pembelajaran pada semester ini.' }}</td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ $isK13 ? 8 : 5 }}" class="num" style="padding: 14px; color: #64748B;">Belum ada nilai tercatat pada semester ini.</td></tr>
            @endforelse
            @if($grades->isNotEmpty())
                <tr class="summary">
                    <td colspan="{{ $isK13 ? 3 : 2 }}" style="text-align: right;">Rata-rata Nilai Akhir</td>
                    <td class="num">{{ $avgScore !== null ? number_format($avgScore, 1) : '-' }}</td>
                    @if($isK13)
                        <td colspan="4">
                            @if($template->show_ranking && $reportCard->class_rank)
                                Peringkat Kelas: <strong>#{{ $reportCard->class_rank }}</strong>
                            @endif
                        </td>
                    @else
                        <td class="num">{{ $avgPredicate }}</td>
                        <td>
                            @if($template->show_ranking && $reportCard->class_rank)
                                Peringkat Kelas: <strong>#{{ $reportCard->class_rank }}</strong>
                            @endif
                        </td>
                    @endif
                </tr>
            @endif
            </tbody>
        </table>

        @if($template->show_extracurricular)
            <div class="section-kicker">B. Kegiatan Ekstrakurikuler</div>
            <table class="grades">
                <thead>
                <tr>
                    <th style="width: 28px;">No</th>
                    <th style="width: 34%; text-align: left;">Kegiatan Ekstrakurikuler</th>
                    <th style="width: 15%;">Predikat</th>
                    <th style="text-align: left;">Keterangan</th>
                </tr>
                </thead>
                <tbody>
                @forelse($extras as $ei => $ex)
                    <tr class="{{ $ei % 2 === 1 ? 'zebra' : '' }}">
                        <td class="num" style="color: #64748B;">{{ sprintf('%02d', $ei + 1) }}</td>
                        <td><strong>{{ $ex['name'] ?? '-' }}</strong></td>
                        <td class="num">{{ $ex['predicate'] ?? 'Baik' }}</td>
                        <td>{{ $ex['notes'] ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td class="num muted">01</td>
                        <td class="muted">-</td>
                        <td class="num muted">-</td>
                        <td class="muted">Belum ada catatan kegiatan ekstrakurikuler.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        @endif

        <table class="grid-2">
            <tr>
                @if($template->show_attendance)
                    <td style="width: 38%; padding-right: 12px;">
                        <div class="section-kicker" style="margin-top: 4px;">C. Ketidakhadiran</div>
                        <table class="att-table" style="border: 0.7px solid #CBD5E1;">
                            <tr><td>Sakit</td><td style="text-align: right;"><strong>{{ $att['sick'] ?? 0 }}</strong> hari</td></tr>
                            <tr><td>Izin</td><td style="text-align: right;"><strong>{{ $att['permission'] ?? 0 }}</strong> hari</td></tr>
                            <tr><td style="border-bottom: none;">Tanpa Keterangan (Alpa)</td><td style="text-align: right; border-bottom: none;"><strong>{{ $att['absent'] ?? 0 }}</strong> hari</td></tr>
                        </table>
                    </td>
                @endif
                @if($template->show_notes)
                    <td style="{{ $template->show_attendance ? 'width: 62%;' : 'width: 100%;' }}">
                        <div class="section-kicker" style="margin-top: 4px;">{{ $template->show_attendance ? 'D.' : 'C.' }} Catatan Wali Kelas</div>
                        <div class="note-card">
                            {{ $reportCard->homeroom_note ?: 'Terus pertahankan sikap belajar yang tekun, disiplin, dan aktif dalam seluruh kegiatan sekolah.' }}
                        </div>
                    </td>
                @endif
            </tr>
        </table>

        <div class="scale-strip">
            <strong style="color: #0B1F3A;">Skala Predikat:</strong>
            @foreach($template->gradingScale() as $row)
                <strong>{{ $row['grade'] }}</strong> ({{ $row['min'] }}–{{ $row['max'] }}: {{ $row['desc'] }})@if(! $loop->last) &nbsp;|&nbsp; @endif
            @endforeach
            @if($template->footer_text)
                <br>{{ $template->footer_text }}
            @endif
        </div>

        <table class="signatures">
            <tr>
                <td style="width: 31%;">
                    <div>&nbsp;</div>
                    <div>Mengetahui,</div>
                    <div>Orang Tua / Wali</div>
                    <div class="sig-space"></div>
                    <div><span class="sig-line">{{ $student->parent_name ?: ' ' }}</span></div>
                    <div class="sig-meta">Orang Tua / Wali Murid</div>
                </td>
                <td style="width: 34%;">
                    <div>{{ $city ? $city.', ' : '' }}{{ $issuedDate }}</div>
                    <div>&nbsp;</div>
                    <div>Wali Kelas {{ $academicClass?->name ?? '' }}</div>
                    <div class="sig-space"></div>
                    <div><span class="sig-line">{{ $academicClass?->homeroomTeacher?->full_name ?? '........................' }}</span></div>
                    @if($academicClass?->homeroomTeacher?->nip_or_nuptk)
                        <div class="sig-meta">NIP/NIY. {{ $academicClass->homeroomTeacher->nip_or_nuptk }}</div>
                    @endif
                </td>
                <td style="width: 35%;">
                    <div>&nbsp;</div>
                    <div>Mengetahui,</div>
                    <div>{{ $school->signatory_title ?: 'Kepala Sekolah' }}</div>
                    <div class="sig-space">
                        @if($reportCard->isPublished() && ! empty($stampDataUri))
                            <img src="{{ $stampDataUri }}" alt="Stempel" style="position: absolute; left: 2px; top: -4px; width: 52px; height: 52px; opacity: 0.78;">
                        @endif
                        @if($reportCard->isPublished() && ! empty($signatureDataUri))
                            <img src="{{ $signatureDataUri }}" alt="TTD" style="position: absolute; left: 24px; top: 4px; max-width: 108px; max-height: 44px;">
                        @endif
                    </div>
                    <div><span class="sig-line">{{ $school->signatory_name ?: '........................' }}</span></div>
                    @if($school->signatory_nip)
                        <div class="sig-meta">NIP/NIY. {{ $school->signatory_nip }}</div>
                    @endif
                </td>
            </tr>
        </table>

        @if(! empty($qrDataUri))
            <div class="qr-strip">
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="width: 56px; vertical-align: middle;">
                            <img src="{{ $qrDataUri }}" alt="QR Verifikasi Rapor" style="width: 48px; height: 48px; display: block; border: 0.8px solid #CBD5E1; padding: 1.5px; background: #FFFFFF;">
                        </td>
                        <td style="vertical-align: middle; font-size: 7.4px; color: #475569; padding-left: 6px;">
                            <strong style="color: #0B1F3A; text-transform: uppercase; letter-spacing: 0.5px;">Verifikasi Keaslian Rapor Elektronik</strong><br>
                            Pindai QR untuk mencocokkan nilai rata-rata, status terbit, dan identitas siswa secara langsung di server resmi Aplika.<br>
                            Kode HMAC-SHA256: <strong style="color: #0B1F3A;">{{ $refHash }}</strong>
                        </td>
                    </tr>
                </table>
            </div>
        @endif
    </div>

    @if($microtext !== '')
        <div class="microtext-strip">{{ $microtext }}</div>
    @endif
    <div class="page-footer">
        <table>
            <tr>
                <td><strong>{{ $student->full_name }}</strong> &middot; NIS {{ $student->nis }} &middot; Kelas {{ $academicClass?->name ?? '-' }}</td>
                <td style="text-align: right;">{{ $term->label }} &middot; {{ $school->name }} &middot; Ref {{ $refHash }}</td>
            </tr>
        </table>
    </div>
</body>
</html>
