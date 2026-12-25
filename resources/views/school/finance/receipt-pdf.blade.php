@php
    use App\Support\IndonesianFormat;
    $bill = $payment->bill;
    $student = $bill?->student;
    $isPaid = $bill && $bill->status === \App\Models\StudentBill::STATUS_PAID;
    $accentHex = $isPaid ? '#0D9488' : '#D97706';
    $badgeBg = $isPaid ? '#ECFDF5' : '#FFFBEB';
    $badgeBorder = $isPaid ? '#6EE7B7' : '#FCD34D';
    $badgeText = $isPaid ? '#047857' : '#B45309';
    $remaining = (float) ($bill?->remainingAmount() ?? 0);
    $city = $school->resolvedCity();
    $terbilangText = IndonesianFormat::terbilang((float) $payment->amount);
    $refHash = $security['verifyCode'] ?? strtoupper(substr(hash('sha256', $payment->id.'|'.$payment->receipt_number), 0, 12));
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
    <title>Kwitansi — {{ $payment->receipt_number }}</title>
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
        .hero-band { width: 100%; border-collapse: collapse; background: #0B1F3A; color: #FFFFFF; border-radius: 6px; margin-bottom: 18px; }
        .hero-band td { padding: 12px 15px; vertical-align: middle; }
        .hero-kicker { font-size: 7.3px; text-transform: uppercase; letter-spacing: 0.9px; color: #94A3B8; font-weight: bold; margin-bottom: 2px; }
        .hero-val { font-size: 9.8px; font-weight: bold; color: #F8FAFC; }
        .hero-amt-lbl { font-size: 7.3px; text-transform: uppercase; letter-spacing: 0.9px; color: #5EEAD4; font-weight: bold; text-align: right; margin-bottom: 2px; }
        .hero-amt { font-size: 19px; font-weight: bold; color: #FFFFFF; text-align: right; }

        .section-kicker { font-size: 7.5px; text-transform: uppercase; letter-spacing: 0.9px; color: #64748B; font-weight: bold; margin-bottom: 6px; border-bottom: 1.5px solid #0D9488; display: inline-block; padding-bottom: 2px; }
        table.info { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        table.info td { padding: 5.5px 4px; border-bottom: 0.6px solid #F1F5F9; vertical-align: top; font-size: 9.2px; }
        table.info .lbl { width: 25%; color: #64748B; }
        table.info .sep { width: 2%; color: #94A3B8; }
        .terbilang { border-left: 3px solid {{ $accentHex }}; background: #F8FAFC; padding: 8px 12px; font-size: 9px; color: #0B1F3A; font-style: italic; font-weight: bold; margin-bottom: 16px; }

        table.items { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        table.items th {
            background: #F1F5F9; color: #334155; font-size: 7.6px; font-weight: bold; text-transform: uppercase;
            letter-spacing: 0.6px; padding: 8px 10px; border-top: 1px solid #CBD5E1; border-bottom: 1.5px solid #0B1F3A; text-align: left;
        }
        table.items td { padding: 10px 10px; border-bottom: 0.8px solid #E2E8F0; font-size: 9.2px; }
        table.items .total-row td { background: #F8FAFC; border-top: 1.5px solid #0B1F3A; border-bottom: 2px solid {{ $accentHex }}; font-weight: bold; font-size: 10.2px; color: #0B1F3A; }
        .right { text-align: right; }
        .center { text-align: center; }

        table.sig { width: 100%; border-collapse: collapse; margin-top: 24px; page-break-inside: avoid; }
        table.sig td { vertical-align: top; font-size: 9px; color: #334155; }
        .status-note { background: #F8FAFC; border: 0.8px solid #E2E8F0; border-radius: 5px; padding: 9px 12px; font-size: 8.3px; color: #475569; line-height: 1.55; }
        .sig-space { height: 58px; position: relative; margin: 4px auto; width: 160px; }
        .sig-name { font-weight: bold; color: #0B1F3A; border-top: 1px solid #94A3B8; display: inline-block; padding-top: 3px; min-width: 135px; }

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
                    <div class="doc-title">KWITANSI PEMBAYARAN</div>
                    <div class="doc-sub">No. Kwitansi: <strong>{{ $payment->receipt_number }}</strong> &middot; Ref Tagihan: {{ $bill?->bill_number ?? '-' }}</div>
                </td>
                <td style="text-align: right; vertical-align: middle;">
                    <span class="status-badge">{{ $isPaid ? 'LUNAS' : 'ANGSURAN' }}</span>
                </td>
            </tr>
        </table>

        <table class="hero-band">
            <tr>
                <td style="width: 34%;">
                    <div class="hero-kicker">Tanggal Pembayaran</div>
                    <div class="hero-val">{{ IndonesianFormat::date($payment->payment_date) }}</div>
                </td>
                <td style="width: 32%; border-left: 1px solid #1E3A5F;">
                    <div class="hero-kicker">Metode Pembayaran</div>
                    <div class="hero-val">{{ $payment->methodLabel() }}</div>
                </td>
                <td style="width: 34%; border-left: 1px solid #1E3A5F;">
                    <div class="hero-amt-lbl">Nominal Diterima</div>
                    <div class="hero-amt">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</div>
                </td>
            </tr>
        </table>

        <div class="section-kicker">Bukti Penerimaan Pembayaran</div>
        <table class="info">
            <tr>
                <td class="lbl">Sudah Terima Dari</td><td class="sep">:</td>
                <td><strong>{{ $student?->parent_name ?: ('Orang Tua / Wali '.$student?->full_name) }}</strong></td>
            </tr>
            <tr>
                <td class="lbl">Peserta Didik</td><td class="sep">:</td>
                <td><strong>{{ $student?->full_name ?? '-' }}</strong> &nbsp;&middot;&nbsp; NIS {{ $student?->nis ?? '-' }} &nbsp;&middot;&nbsp; Kelas {{ $student?->academicClass?->name ?? '-' }}</td>
            </tr>
            <tr>
                <td class="lbl">Untuk Pembayaran</td><td class="sep">:</td>
                <td>{{ $bill?->feeType?->name ?? '-' }} — Periode {{ $bill?->period_label ?? '-' }}</td>
            </tr>
        </table>

        <div class="terbilang">
            Terbilang: {{ $terbilangText }}
        </div>

        <table class="items">
            <thead>
            <tr>
                <th class="center" style="width: 34px;">No</th>
                <th>Uraian Tagihan</th>
                <th class="right" style="width: 24%;">Tagihan Bersih</th>
                <th class="right" style="width: 22%;">Dibayar Kali Ini</th>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td class="center" style="color: #64748B;">01</td>
                <td>
                    <strong style="color: #0B1F3A;">{{ $bill?->feeType?->name ?? '-' }} ({{ $bill?->period_label ?? '-' }})</strong>
                    @if((float) ($bill?->discount_amount ?? 0) > 0)
                        <div style="font-size: 8px; color: #047857; margin-top: 2px;">
                            Potongan/Beasiswa: -Rp {{ number_format((float) $bill->discount_amount, 0, ',', '.') }}
                            {{ $bill->discount_note ? '('.$bill->discount_note.')' : '' }}
                        </div>
                    @endif
                </td>
                <td class="right">Rp {{ number_format((float) ($bill?->netAmount() ?? 0), 0, ',', '.') }}</td>
                <td class="right" style="font-weight: bold; color: #0B1F3A;">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
            </tr>
            <tr class="total-row">
                <td colspan="3" class="right">TOTAL DITERIMA</td>
                <td class="right">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
            </tr>
            </tbody>
        </table>

        <table class="sig">
            <tr>
                <td style="width: 40%; padding-right: 10px;">
                    <div class="status-note">
                        <table style="width: 100%; border-collapse: collapse;">
                            <tr>
                                @if($qrDataUri)
                                    <td style="width: 64px; vertical-align: middle; padding-right: 7px;">
                                        <img src="{{ $qrDataUri }}" alt="QR Verifikasi" style="width: 58px; height: 58px; display: block; border: 1px solid #CBD5E1; padding: 1.5px; background: #FFFFFF;">
                                    </td>
                                @endif
                                <td style="vertical-align: middle; font-size: 7.7px;">
                                    <strong style="color: #0B1F3A;">Status: {{ $bill?->statusLabel() ?? '-' }}</strong><br>
                                    @if($remaining > 0)
                                        Sisa: <strong style="color: #B91C1C;">Rp {{ number_format($remaining, 0, ',', '.') }}</strong>
                                    @else
                                        Lunas sepenuhnya.
                                    @endif
                                    <div style="margin-top: 3px; font-size: 6.8px; color: #64748B;">Pindai QR untuk cek keaslian.<br><strong style="color: #0B1F3A;">{{ $refHash }}</strong></div>
                                </td>
                            </tr>
                        </table>
                    </div>
                </td>
                <td style="width: 24%; text-align: center;">
                    <div>&nbsp;</div>
                    <div>Penyetor / Wali Murid,</div>
                    <div class="sig-space"></div>
                    <div><span class="sig-name">&nbsp;</span></div>
                </td>
                <td style="width: 36%; text-align: center;">
                    <div>{{ $city ? $city.', ' : '' }}{{ IndonesianFormat::date($payment->payment_date) }}</div>
                    <div>Bendahara / Penerima,</div>
                    <div class="sig-space">
                        @if($stampUri)
                            <img src="{{ $stampUri }}" alt="Stempel" style="position: absolute; left: 4px; top: -4px; width: 58px; height: 58px; opacity: 0.75;">
                        @endif
                        @if($sigUri)
                            <img src="{{ $sigUri }}" alt="TTD" style="position: absolute; left: 26px; top: 4px; max-width: 115px; max-height: 48px;">
                        @endif
                    </div>
                    <div><span class="sig-name">{{ $payment->receiver?->name ?? 'Bendahara Sekolah' }}</span></div>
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
                <td><strong>{{ $school->name }}</strong> &middot; Kwitansi sah sebagai bukti pembayaran resmi</td>
                <td style="text-align: right;">Dicetak {{ IndonesianFormat::dateTime(now()) }} &middot; Ref {{ $refHash }}</td>
            </tr>
        </table>
    </div>
</body>
</html>
