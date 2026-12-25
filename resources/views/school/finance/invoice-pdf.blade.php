@php
    use App\Models\StudentBill;
    use App\Support\IndonesianFormat;

    $student = $bill->student;
    $isPaid = $bill->status === StudentBill::STATUS_PAID;
    $isPartial = $bill->status === StudentBill::STATUS_PARTIAL;
    $accentHex = $isPaid ? '#0D9488' : ($isPartial ? '#D97706' : '#DC2626');
    $badgeBg = $isPaid ? '#ECFDF5' : ($isPartial ? '#FFFBEB' : '#FEF2F2');
    $badgeBorder = $isPaid ? '#6EE7B7' : ($isPartial ? '#FCD34D' : '#FECACA');
    $badgeText = $isPaid ? '#047857' : ($isPartial ? '#B45309' : '#B91C1C');
    $stampLabel = $isPaid ? 'LUNAS' : ($isPartial ? 'SEBAGIAN' : 'BELUM LUNAS');
    $city = $school->resolvedCity();
    $netAmount = (float) $bill->netAmount();
    $remaining = (float) $bill->remainingAmount();
    $terbilangTarget = $remaining > 0 ? $remaining : $netAmount;
    $refHash = $security['verifyCode'] ?? strtoupper(substr(hash('sha256', $bill->id.'|'.$bill->bill_number), 0, 12));
    $securityBgUri = $security['securityBgUri'] ?? null;
    $qrDataUri = $security['qrDataUri'] ?? null;
    $microtext = $security['microtext'] ?? '';
    $sigUri = $school->signatureBase64DataUri();
    $stampUri = $school->stampBase64DataUri();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice — {{ $bill->bill_number }}</title>
    <style>
        @page { margin: 0 0 22mm 0; size: A4 portrait; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.2px; color: #0F172A; line-height: 1.46; margin: 0; padding: 0; }
        .security-bg { position: fixed; top: 0; left: 0; width: 210mm; height: 297mm; z-index: -10; }
        .microtext-strip {
            position: fixed; bottom: 32px; left: 16mm; right: 16mm; font-size: 5px;
            letter-spacing: 0.6px; color: #94A3B8; text-align: center; overflow: hidden;
            white-space: nowrap; border-top: 0.5px dashed #CBD5E1; padding-top: 3px;
        }
        .top-rail { width: 100%; border-collapse: collapse; }
        .top-rail td { height: 7px; padding: 0; font-size: 0; line-height: 0; }
        .page-pad { padding: 12mm 16mm 10mm 16mm; position: relative; }
        .watermark {
            position: fixed; top: 44%; left: 18%; font-size: 72px; font-weight: bold;
            letter-spacing: 12px; color: #0D9488; opacity: 0.05; transform: rotate(-24deg); z-index: -1;
        }
        .doc-head { width: 100%; border-collapse: collapse; margin: 10px 0 14px; }
        .doc-title { font-size: 15px; font-weight: bold; color: #0B1F3A; letter-spacing: 0.5px; }
        .doc-sub { font-size: 8.8px; color: #64748B; margin-top: 2px; }
        .status-badge {
            display: inline-block; padding: 4px 12px; border-radius: 999px;
            background: {{ $badgeBg }}; border: 1px solid {{ $badgeBorder }}; color: {{ $badgeText }};
            font-size: 8px; font-weight: bold; letter-spacing: 0.8px; text-transform: uppercase;
        }
        .hero-band { width: 100%; border-collapse: collapse; background: #0B1F3A; color: #FFFFFF; border-radius: 6px; margin-bottom: 16px; }
        .hero-band td { padding: 11px 15px; vertical-align: middle; }
        .hero-kicker { font-size: 7.3px; text-transform: uppercase; letter-spacing: 0.9px; color: #94A3B8; font-weight: bold; margin-bottom: 2px; }
        .hero-val { font-size: 9.8px; font-weight: bold; color: #F8FAFC; }
        .hero-amt-lbl { font-size: 7.3px; text-transform: uppercase; letter-spacing: 0.9px; color: #5EEAD4; font-weight: bold; text-align: right; margin-bottom: 2px; }
        .hero-amt { font-size: 18px; font-weight: bold; color: #FFFFFF; text-align: right; }

        .meta-grid { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .meta-grid td { vertical-align: top; }
        .section-kicker { font-size: 7.5px; text-transform: uppercase; letter-spacing: 0.9px; color: #64748B; font-weight: bold; margin-bottom: 5px; border-bottom: 1.5px solid #0D9488; display: inline-block; padding-bottom: 2px; }
        .client-name { font-size: 11px; font-weight: bold; color: #0B1F3A; margin: 2px 0; }
        .client-sub { font-size: 8.7px; color: #475569; line-height: 1.5; }
        .meta-kv { width: 100%; border-collapse: collapse; font-size: 8.7px; }
        .meta-kv td { padding: 3px 0; border-bottom: 0.6px solid #F1F5F9; }
        .meta-kv .k { color: #64748B; white-space: nowrap; }
        .meta-kv .v { text-align: right; font-weight: bold; color: #0F172A; white-space: nowrap; }

        table.items { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.items th {
            background: #F1F5F9; color: #334155; font-size: 7.6px; font-weight: bold; text-transform: uppercase;
            letter-spacing: 0.6px; padding: 8px 10px; border-top: 1px solid #CBD5E1; border-bottom: 1.5px solid #0B1F3A; text-align: left;
        }
        table.items td { padding: 9px 10px; border-bottom: 0.8px solid #E2E8F0; font-size: 9px; vertical-align: top; }
        .right { text-align: right; }
        .center { text-align: center; }

        table.totals-wrap { width: 100%; border-collapse: collapse; margin: 4px 0 14px; }
        table.totals-wrap td { vertical-align: top; }
        table.totals { width: 100%; border-collapse: collapse; font-size: 8.8px; }
        table.totals td { padding: 4px 6px; border-bottom: 0.6px solid #F1F5F9; }
        table.totals .t-lbl { color: #64748B; }
        table.totals .t-val { text-align: right; font-weight: bold; white-space: nowrap; }
        table.totals .grand td {
            padding: 7px 6px; border-top: 1.5px solid #0B1F3A; border-bottom: 2px solid {{ $accentHex }};
            background: #F8FAFC; font-size: 10.6px; font-weight: bold; color: #0B1F3A;
        }
        .terbilang { border-left: 3px solid {{ $accentHex }}; background: #F8FAFC; padding: 7px 11px; font-size: 8.6px; color: #334155; }
        .terbilang strong { color: #0B1F3A; font-style: italic; }

        .sub-title { font-size: 7.8px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.7px; color: #0B1F3A; margin: 14px 0 5px; }
        table.sign-row { width: 100%; border-collapse: collapse; margin-top: 20px; page-break-inside: avoid; }
        table.sign-row td { vertical-align: top; }
        .info-card { background: #F8FAFC; border: 0.8px solid #E2E8F0; border-radius: 5px; padding: 9px 12px; font-size: 8.2px; color: #475569; line-height: 1.5; }
        .sig-box { text-align: center; font-size: 8.9px; color: #334155; }
        .sig-space { height: 56px; position: relative; margin: 4px auto; width: 170px; }
        .sig-name { font-weight: bold; color: #0B1F3A; border-top: 1px solid #94A3B8; display: inline-block; padding-top: 3px; min-width: 140px; }

        .page-footer {
            position: fixed; bottom: 0; left: 0; right: 0; padding: 8px 16mm 9px 16mm;
            background: #F8FAFC; border-top: 1px solid #E2E8F0; font-size: 7.5px; color: #64748B;
        }
        .page-footer table { width: 100%; border-collapse: collapse; }
    </style>
</head>
<body>
    @if($securityBgUri)
        <img src="{{ $securityBgUri }}" alt="" class="security-bg">
    @endif
    @if($isPaid)
        <div class="watermark">LUNAS</div>
    @endif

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
                    <div class="doc-title">INVOICE TAGIHAN SISWA</div>
                    <div class="doc-sub">No. Tagihan: <strong>{{ $bill->bill_number }}</strong></div>
                </td>
                <td style="text-align: right; vertical-align: middle;">
                    <span class="status-badge">{{ $stampLabel }}</span>
                </td>
            </tr>
        </table>

        <table class="hero-band">
            <tr>
                <td style="width: 34%;">
                    <div class="hero-kicker">Periode Tagihan</div>
                    <div class="hero-val">{{ $bill->period_label ?: '-' }}</div>
                </td>
                <td style="width: 32%; border-left: 1px solid #1E3A5F;">
                    <div class="hero-kicker">Jatuh Tempo</div>
                    <div class="hero-val">{{ $bill->due_date ? IndonesianFormat::date($bill->due_date) : '-' }}</div>
                </td>
                <td style="width: 34%; border-left: 1px solid #1E3A5F;">
                    <div class="hero-amt-lbl">{{ $remaining > 0 ? 'Sisa Yang Harus Dibayar' : 'Total Tagihan Lunas' }}</div>
                    <div class="hero-amt">Rp {{ number_format($remaining > 0 ? $remaining : $netAmount, 0, ',', '.') }}</div>
                </td>
            </tr>
        </table>

        <table class="meta-grid">
            <tr>
                <td style="width: 53%; padding-right: 16px;">
                    <div class="section-kicker">Ditagihkan Kepada</div>
                    <div class="client-name">{{ $student?->parent_name ?: ('Orang Tua / Wali '.$student?->full_name) }}</div>
                    <div class="client-sub">
                        Peserta Didik: <strong>{{ $student?->full_name ?? '-' }}</strong><br>
                        NIS / NISN: {{ $student?->nis ?? '-' }} / {{ $student?->nisn ?? '-' }} &middot; Kelas: {{ $student?->academicClass?->name ?? '-' }}
                    </div>
                </td>
                <td style="width: 47%; padding-left: 14px; border-left: 1px solid #E2E8F0;">
                    <div class="section-kicker">Rincian Tagihan</div>
                    <table class="meta-kv">
                        <tr><td class="k">Nomor Tagihan</td><td class="v">{{ $bill->bill_number }}</td></tr>
                        <tr><td class="k">Tanggal Cetak</td><td class="v">{{ IndonesianFormat::date(now()) }}</td></tr>
                        <tr><td class="k">Jatuh Tempo</td><td class="v">{{ $bill->due_date ? IndonesianFormat::date($bill->due_date) : '-' }}</td></tr>
                    </table>
                </td>
            </tr>
        </table>

        <table class="items">
            <thead>
            <tr>
                <th class="center" style="width: 34px;">No</th>
                <th>Uraian Tagihan</th>
                <th style="width: 22%;">Periode</th>
                <th class="right" style="width: 22%;">Jumlah</th>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td class="center" style="color: #64748B;">01</td>
                <td>
                    <strong style="color: #0B1F3A;">{{ $bill->feeType?->name ?? '-' }}</strong>
                    @if((float) $bill->discount_amount > 0)
                        <div style="font-size: 8px; color: #047857; margin-top: 2px;">
                            Menerima potongan/beasiswa {{ $bill->discount_note ? '('.$bill->discount_note.')' : '' }}
                        </div>
                    @endif
                </td>
                <td style="color: #334155;">{{ $bill->period_label ?: '-' }}</td>
                <td class="right" style="font-weight: bold;">Rp {{ number_format((float) $bill->amount, 0, ',', '.') }}</td>
            </tr>
            </tbody>
        </table>

        <table class="totals-wrap">
            <tr>
                <td style="width: 52%; padding-right: 16px;">
                    <div class="terbilang">
                        <span style="text-transform: uppercase; font-size: 7.2px; letter-spacing: 0.7px; color: #64748B; display: block; margin-bottom: 2px;">Terbilang</span>
                        <strong>{{ IndonesianFormat::terbilang($terbilangTarget) }}</strong>
                    </div>
                </td>
                <td style="width: 48%;">
                    <table class="totals">
                        <tr><td class="t-lbl">Subtotal</td><td class="t-val">Rp {{ number_format((float) $bill->amount, 0, ',', '.') }}</td></tr>
                        @if((float) $bill->discount_amount > 0)
                            <tr><td class="t-lbl">Potongan / Beasiswa</td><td class="t-val" style="color: #047857;">-Rp {{ number_format((float) $bill->discount_amount, 0, ',', '.') }}</td></tr>
                        @endif
                        <tr><td class="t-lbl">Sudah Dibayar</td><td class="t-val" style="color: #0D9488;">Rp {{ number_format((float) $bill->paid_amount, 0, ',', '.') }}</td></tr>
                        <tr class="grand">
                            <td>{{ $remaining > 0 ? 'SISA TAGIHAN' : 'LUNAS' }}</td>
                            <td style="text-align: right;">Rp {{ number_format($remaining, 0, ',', '.') }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        @if($bill->payments->isNotEmpty())
            <div class="sub-title">Riwayat Pembayaran Tercatat</div>
            <table class="items" style="margin-bottom: 8px;">
                <thead>
                <tr>
                    <th>No. Kwitansi</th>
                    <th>Tanggal</th>
                    <th>Metode</th>
                    <th class="right">Nominal</th>
                </tr>
                </thead>
                <tbody>
                @foreach($bill->payments as $pay)
                    <tr>
                        <td style="font-weight: bold; color: #0B1F3A;">{{ $pay->receipt_number }}</td>
                        <td>{{ IndonesianFormat::date($pay->payment_date) }}</td>
                        <td>{{ $pay->methodLabel() }}</td>
                        <td class="right" style="font-weight: bold;">Rp {{ number_format((float) $pay->amount, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif

        <table class="sign-row">
            <tr>
                <td style="width: 58%; padding-right: 20px;">
                    @if($remaining > 0 && $school->hasBankAccount())
                        <div class="info-card" style="margin-bottom: 8px; border-left: 3px solid #0B1F3A;">
                            <strong style="color: #0B1F3A;">Transfer ke Rekening Resmi Sekolah</strong><br>
                            Bank <strong>{{ $school->bank_name }}</strong> &middot; No. Rek: <strong style="font-size: 9.2px; color: #0B1F3A;">{{ $school->bank_account_number }}</strong><br>
                            @if($school->bank_account_holder)
                                a.n. <strong>{{ $school->bank_account_holder }}</strong>
                            @endif
                            @if($school->payment_instructions)
                                <div style="margin-top: 3px; font-size: 7.7px; color: #475569;">{{ $school->payment_instructions }}</div>
                            @endif
                        </div>
                    @endif
                    <div class="info-card">
                        <table style="width: 100%; border-collapse: collapse;">
                            <tr>
                                @if($qrDataUri)
                                    <td style="width: 72px; vertical-align: middle; padding-right: 9px;">
                                        <img src="{{ $qrDataUri }}" alt="QR Verifikasi" style="width: 64px; height: 64px; display: block; border: 1px solid #CBD5E1; padding: 2px; background: #FFFFFF;">
                                    </td>
                                @endif
                                <td style="vertical-align: middle;">
                                    <strong style="color: #0B1F3A;">Verifikasi Tagihan Resmi</strong><br>
                                    @if($remaining > 0)
                                        Pindai QR untuk mencocokkan nominal &amp; status tagihan di server Aplika sebelum membayar.
                                    @else
                                        Tagihan ini telah lunas sepenuhnya. Pindai QR untuk verifikasi keaslian dokumen.
                                    @endif
                                    <div style="margin-top: 4px; font-size: 7.2px; color: #64748B;">Kode: <strong style="color: #0B1F3A;">{{ $refHash }}</strong></div>
                                </td>
                            </tr>
                        </table>
                    </div>
                </td>
                <td style="width: 42%;" class="sig-box">
                    <div>{{ $city ? $city.', ' : '' }}{{ IndonesianFormat::date(now()) }}</div>
                    <div>Bendahara / Bagian Keuangan,</div>
                    <div class="sig-space">
                        @if($isPaid && $stampUri)
                            <img src="{{ $stampUri }}" alt="Stempel" style="position: absolute; left: 10px; top: -4px; width: 58px; height: 58px; opacity: 0.75;">
                        @endif
                        @if($isPaid && $sigUri)
                            <img src="{{ $sigUri }}" alt="TTD" style="position: absolute; left: 32px; top: 4px; max-width: 115px; max-height: 48px;">
                        @endif
                    </div>
                    <div><span class="sig-name">Bendahara {{ $school->name }}</span></div>
                </td>
            </tr>
        </table>
    </div>

    @if($microtext !== '')
        <div class="microtext-strip">{{ $microtext }}</div>
    @endif
    <div class="page-footer">
        <table>
            <tr>
                <td><strong>{{ $school->name }}</strong> &middot; Dokumen keuangan resmi</td>
                <td style="text-align: right;">Dicetak {{ IndonesianFormat::dateTime(now()) }} &middot; Ref {{ $refHash }}</td>
            </tr>
        </table>
    </div>
</body>
</html>
