@php
    use App\Models\PpdbApplicant;
    use App\Support\IndonesianFormat;

    $city = $school->resolvedCity();
    $printedAt = IndonesianFormat::dateTime(now());
    $admPalette = match ($applicant->admission_status) {
        PpdbApplicant::ADMISSION_ACCEPTED => ['bg' => '#ECFDF5', 'border' => '#6EE7B7', 'text' => '#047857'],
        PpdbApplicant::ADMISSION_REJECTED => ['bg' => '#FEF2F2', 'border' => '#FECACA', 'text' => '#B91C1C'],
        default => ['bg' => '#EFF6FF', 'border' => '#BFDBFE', 'text' => '#1D4ED8'],
    };
    $refHash = strtoupper(substr(hash('sha256', $applicant->id.'|'.$applicant->registration_code), 0, 12));
    $sigUri = $school->signatureBase64DataUri();
    $stampUri = $school->stampBase64DataUri();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Bukti Pendaftaran PPDB — {{ $applicant->registration_code }}</title>
    <style>
        @page { margin: 0 0 22mm 0; size: A4 portrait; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.2px; color: #0F172A; line-height: 1.46; margin: 0; padding: 0; }
        .top-rail { width: 100%; border-collapse: collapse; }
        .top-rail td { height: 7px; padding: 0; font-size: 0; line-height: 0; }
        .page-pad { padding: 12mm 16mm 10mm 16mm; }

        .doc-head { width: 100%; border-collapse: collapse; margin: 10px 0 14px; }
        .doc-title { font-size: 14px; font-weight: bold; color: #0B1F3A; letter-spacing: 0.4px; }
        .doc-sub { font-size: 8.6px; color: #64748B; margin-top: 2px; }
        .status-badge {
            display: inline-block; padding: 4px 12px; border-radius: 999px;
            background: {{ $admPalette['bg'] }}; border: 1px solid {{ $admPalette['border'] }}; color: {{ $admPalette['text'] }};
            font-size: 8px; font-weight: bold; letter-spacing: 0.7px; text-transform: uppercase;
        }

        .hero-band { width: 100%; border-collapse: collapse; background: #0B1F3A; color: #FFFFFF; margin-bottom: 18px; }
        .hero-band td { padding: 11px 15px; vertical-align: middle; }
        .hero-kicker { font-size: 7.3px; text-transform: uppercase; letter-spacing: 0.9px; color: #94A3B8; font-weight: bold; margin-bottom: 2px; }
        .hero-code { font-size: 16px; font-weight: bold; color: #FFFFFF; letter-spacing: 0.7px; }
        .hero-val { font-size: 9.8px; font-weight: bold; color: #5EEAD4; text-align: right; }

        .section-kicker { font-size: 7.5px; text-transform: uppercase; letter-spacing: 0.9px; color: #64748B; font-weight: bold; margin: 12px 0 6px; border-bottom: 1.5px solid #0D9488; display: inline-block; padding-bottom: 2px; }
        table.kv { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.kv td { padding: 5px 4px; border-bottom: 0.6px solid #F1F5F9; vertical-align: top; font-size: 9.1px; }
        table.kv .lbl { width: 32%; color: #64748B; }
        table.kv .sep { width: 2%; color: #94A3B8; }
        .photo-frame {
            width: 84px; height: 112px; border: 1px dashed #94A3B8; background: #F8FAFC;
            text-align: center; margin-left: auto; overflow: hidden;
        }
        .photo-frame-filled { border: 1px solid #CBD5E1; background: #FFFFFF; }
        .photo-inner { padding-top: 40px; font-size: 7.6px; color: #64748B; line-height: 1.35; }

        table.status-grid { width: 100%; border-collapse: collapse; margin: 6px 0 14px; }
        table.status-grid td {
            width: 33.33%; padding: 9px 11px; background: #F8FAFC; border: 0.8px solid #E2E8F0;
            text-align: center; vertical-align: middle;
        }
        .sg-lbl { font-size: 7.3px; text-transform: uppercase; letter-spacing: 0.7px; color: #64748B; margin-bottom: 3px; }
        .sg-val { font-size: 9.8px; font-weight: bold; color: #0B1F3A; }

        .note-strip {
            border-left: 3px solid #0D9488; background: #F8FAFC; padding: 9px 12px;
            font-size: 8.3px; color: #475569; margin: 12px 0 16px; line-height: 1.5;
        }

        table.sig { width: 100%; border-collapse: collapse; margin-top: 18px; page-break-inside: avoid; }
        table.sig td { width: 50%; text-align: center; vertical-align: top; font-size: 9px; color: #334155; }
        .sig-space { height: 56px; position: relative; margin: 4px auto; width: 165px; }
        .sig-name { font-weight: bold; color: #0B1F3A; border-top: 1px solid #94A3B8; display: inline-block; padding-top: 3px; min-width: 145px; }

        .page-footer {
            position: fixed; bottom: 0; left: 0; right: 0; padding: 8px 16mm 9px 16mm;
            background: #F8FAFC; border-top: 1px solid #E2E8F0; font-size: 7.5px; color: #64748B;
        }
        .page-footer table { width: 100%; border-collapse: collapse; }
    </style>
</head>
<body>
    <table class="top-rail">
        <tr>
            <td style="width: 68%; background: #0B1F3A;">&nbsp;</td>
            <td style="width: 32%; background: #0D9488;">&nbsp;</td>
        </tr>
    </table>

    <div class="page-pad">
        @include('pdf.partials.kop-surat', [
            'school' => $school,
            'logoDataUri' => $logoDataUri,
            'showLogo' => true,
            'compact' => true,
        ])

        <table class="doc-head">
            <tr>
                <td>
                    <div class="doc-title">BUKTI PENDAFTARAN PPDB</div>
                    <div class="doc-sub">Tahun Ajaran {{ $school->active_academic_year }} &middot; {{ $applicant->wave_or_track }}</div>
                </td>
                <td style="text-align: right; vertical-align: middle;">
                    <span class="status-badge">{{ $applicant->admissionLabel() }}</span>
                </td>
            </tr>
        </table>

        <table class="hero-band">
            <tr>
                <td style="width: 62%;">
                    <div class="hero-kicker">Nomor Registrasi Pendaftar</div>
                    <div class="hero-code">{{ $applicant->registration_code }}</div>
                </td>
                <td style="width: 38%; border-left: 1px solid #1E3A5F; text-align: right;">
                    <div class="hero-kicker" style="text-align: right;">Tanggal Daftar</div>
                    <div class="hero-val">{{ IndonesianFormat::date($applicant->created_at) }}</div>
                </td>
            </tr>
        </table>

        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="vertical-align: top; padding-right: 16px;">
                    <div class="section-kicker" style="margin-top: 0;">A. Identitas Calon Peserta Didik</div>
                    <table class="kv">
                        <tr><td class="lbl">Nama Lengkap</td><td class="sep">:</td><td><strong>{{ strtoupper($applicant->full_name) }}</strong></td></tr>
                        <tr><td class="lbl">NISN</td><td class="sep">:</td><td>{{ $applicant->nisn ?: '-' }}</td></tr>
                        <tr><td class="lbl">Jenis Kelamin</td><td class="sep">:</td><td>{{ $applicant->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</td></tr>
                        <tr><td class="lbl">Tempat, Tanggal Lahir</td><td class="sep">:</td><td>{{ trim(($applicant->birth_place ?? '').($applicant->birth_date ? ', '.IndonesianFormat::date($applicant->birth_date) : ''), ', ') ?: '-' }}</td></tr>
                        <tr><td class="lbl">Asal Sekolah</td><td class="sep">:</td><td>{{ $applicant->origin_school ?: '-' }}</td></tr>
                    </table>
                </td>
                <td style="width: 96px; vertical-align: top; text-align: right;">
                    @if(! empty($photoDataUri))
                        <div class="photo-frame photo-frame-filled">
                            <img src="{{ $photoDataUri }}" alt="Pas Foto" style="width: 84px; height: 112px; object-fit: cover; display: block;">
                        </div>
                    @else
                        <div class="photo-frame">
                            <div class="photo-inner">
                                <strong>PAS FOTO</strong><br>
                                3 &times; 4 cm
                            </div>
                        </div>
                    @endif
                </td>
            </tr>
        </table>

        <div class="section-kicker">B. Data Orang Tua / Wali &amp; Kontak</div>
        <table class="kv">
            <tr><td class="lbl" style="width: 24%;">Nama Orang Tua / Wali</td><td class="sep">:</td><td>{{ $applicant->parent_name }}</td></tr>
            <tr><td class="lbl">No. Telepon / WhatsApp</td><td class="sep">:</td><td>{{ $applicant->parent_phone }}</td></tr>
            <tr><td class="lbl">Alamat Domisili</td><td class="sep">:</td><td>{{ $applicant->address ?: '-' }}</td></tr>
        </table>

        <div class="section-kicker">C. Ringkasan Status Verifikasi</div>
        <table class="status-grid">
            <tr>
                <td>
                    <div class="sg-lbl">Verifikasi Berkas</div>
                    <div class="sg-val">{{ $applicant->documentLabel() }}</div>
                </td>
                <td>
                    <div class="sg-lbl">Administrasi</div>
                    <div class="sg-val">{{ $applicant->paymentLabel() }}</div>
                </td>
                <td>
                    <div class="sg-lbl">Keputusan Seleksi</div>
                    <div class="sg-val" style="color: {{ $admPalette['text'] }};">{{ $applicant->admissionLabel() }}</div>
                </td>
            </tr>
        </table>

        <div class="note-strip">
            <strong style="color: #0B1F3A;">Petunjuk Daftar Ulang:</strong> Simpan bukti pendaftaran ini dan bawa dokumen asli (Akta Kelahiran, Kartu Keluarga, serta dokumen pendukung sesuai jalur) saat proses verifikasi di sekretariat PPDB {{ $school->name }}.
        </div>

        <table class="sig">
            <tr>
                <td>
                    <div>&nbsp;</div>
                    <div>Orang Tua / Wali Calon Siswa,</div>
                    <div class="sig-space"></div>
                    <div><span class="sig-name">{{ $applicant->parent_name ?: '........................' }}</span></div>
                </td>
                <td>
                    <div>{{ $city ? $city.', ' : '' }}{{ IndonesianFormat::date(now()) }}</div>
                    <div>Panitia PPDB {{ $school->name }},</div>
                    <div class="sig-space">
                        @if($stampUri)
                            <img src="{{ $stampUri }}" alt="Stempel" style="position: absolute; left: 6px; top: -4px; width: 56px; height: 56px; opacity: 0.72;">
                        @endif
                        @if($sigUri)
                            <img src="{{ $sigUri }}" alt="TTD" style="position: absolute; left: 28px; top: 4px; max-width: 112px; max-height: 46px;">
                        @endif
                    </div>
                    <div><span class="sig-name">{{ $school->signatory_name ?: 'Ketua Panitia PPDB' }}</span></div>
                    @if($school->signatory_nip)
                        <div style="font-size: 7.8px; color: #64748B; margin-top: 2px;">NIP/NIY. {{ $school->signatory_nip }}</div>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <div class="page-footer">
        <table>
            <tr>
                <td><strong>{{ $school->name }}</strong> &middot; Bukti resmi pendaftaran PPDB</td>
                <td style="text-align: right;">Dicetak {{ $printedAt }} &middot; Ref {{ $refHash }}</td>
            </tr>
        </table>
    </div>
</body>
</html>
