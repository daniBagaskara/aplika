@php
    use App\Enums\InvoiceStatus;
    use App\Support\IndonesianFormat;

    $isPaid = $invoice->status === InvoiceStatus::Paid;
    $isCancelled = $invoice->status === InvoiceStatus::Cancelled;
    $docTitle = $isPaid ? 'KWITANSI PEMBAYARAN' : 'INVOICE TAGIHAN';
    $stampLabel = $isPaid ? 'LUNAS' : ($isCancelled ? 'DIBATALKAN' : 'MENUNGGU PEMBAYARAN');
    $accentHex = $isPaid ? '#0D9488' : ($isCancelled ? '#64748B' : '#D97706');
    $badgeBg = $isPaid ? '#ECFDF5' : ($isCancelled ? '#F1F5F9' : '#FFFBEB');
    $badgeBorder = $isPaid ? '#6EE7B7' : ($isCancelled ? '#CBD5E1' : '#FCD34D');
    $badgeText = $isPaid ? '#047857' : ($isCancelled ? '#475569' : '#B45309');
    $school = $invoice->school;
    $plan = $invoice->plan;

    $aplikaLogoPath = public_path('assets/images/aplika-logo.jpg');
    $aplikaLogoUri = is_file($aplikaLogoPath)
        ? 'data:image/jpeg;base64,'.base64_encode((string) file_get_contents($aplikaLogoPath))
        : null;

    $refHash = $security['verifyCode'] ?? strtoupper(substr(hash('sha256', $invoice->id.'|'.$invoice->invoice_number.'|'.$invoice->amount), 0, 12));
    $securityBgUri = $security['securityBgUri'] ?? null;
    $qrDataUri = $security['qrDataUri'] ?? null;
    $microtext = $security['microtext'] ?? '';
    $paidDateLabel = $invoice->paid_at
        ? IndonesianFormat::date($invoice->paid_at).' · '.$invoice->paid_at->format('H:i').' WIB'
        : null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $docTitle }} — {{ $invoice->invoice_number }}</title>
    <style>
        @page { margin: 0 0 24mm 0; size: A4 portrait; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.4px;
            color: #0F172A;
            line-height: 1.48;
            margin: 0;
            padding: 0;
            position: relative;
        }
        .security-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 210mm;
            height: 297mm;
            z-index: -10;
        }
        .microtext-strip {
            position: fixed;
            bottom: 34px;
            left: 17mm;
            right: 17mm;
            font-size: 5.1px;
            letter-spacing: 0.7px;
            color: #94A3B8;
            text-align: center;
            overflow: hidden;
            white-space: nowrap;
            border-top: 0.5px dashed #CBD5E1;
            padding-top: 3px;
        }
        /* Top navy + teal accent rail */
        .top-rail { width: 100%; border-collapse: collapse; }
        .top-rail td { height: 7px; padding: 0; font-size: 0; line-height: 0; }
        .page-pad { padding: 14mm 17mm 10mm 17mm; position: relative; }

        /* Watermark */
        .watermark {
            position: fixed;
            top: 42%;
            left: 16%;
            font-size: 72px;
            font-weight: bold;
            letter-spacing: 12px;
            color: {{ $isPaid ? '#0D9488' : '#64748B' }};
            opacity: 0.055;
            transform: rotate(-24deg);
            z-index: -1;
        }

        /* Header */
        .brand-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .logo-img { width: 44px; height: 44px; border-radius: 9px; border: 1px solid #E2E8F0; display: block; }
        .brand-name { font-size: 18px; font-weight: bold; color: #0B1F3A; letter-spacing: -0.3px; line-height: 1.1; }
        .brand-tag { font-size: 8px; font-weight: bold; letter-spacing: 1.4px; text-transform: uppercase; color: #0D9488; margin-top: 2px; }
        .brand-desc { font-size: 8px; color: #64748B; margin-top: 3px; }

        .doc-label { font-size: 16px; font-weight: bold; letter-spacing: 0.6px; color: #0B1F3A; text-align: right; line-height: 1.15; }
        .doc-number { font-size: 9.5px; color: #475569; text-align: right; margin-top: 3px; }
        .status-badge {
            display: inline-block;
            margin-top: 7px;
            padding: 3.5px 12px;
            border-radius: 999px;
            background: {{ $badgeBg }};
            border: 1px solid {{ $badgeBorder }};
            color: {{ $badgeText }};
            font-size: 7.8px;
            font-weight: bold;
            letter-spacing: 0.9px;
            text-transform: uppercase;
        }

        .divider-soft { border-top: 1px solid #E2E8F0; margin: 0 0 18px 0; }

        /* Hero Summary Band */
        .hero-band {
            width: 100%;
            border-collapse: collapse;
            background: #0B1F3A;
            color: #FFFFFF;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        .hero-band td { padding: 13px 16px; vertical-align: middle; }
        .hero-kicker { font-size: 7.5px; text-transform: uppercase; letter-spacing: 1px; color: #94A3B8; font-weight: bold; margin-bottom: 2px; }
        .hero-val-sm { font-size: 10px; font-weight: bold; color: #F8FAFC; }
        .hero-amount-label { font-size: 7.5px; text-transform: uppercase; letter-spacing: 1px; color: #5EEAD4; font-weight: bold; text-align: right; margin-bottom: 2px; }
        .hero-amount { font-size: 20px; font-weight: bold; color: #FFFFFF; text-align: right; letter-spacing: -0.3px; }

        /* Billing 2-col */
        .meta-grid { width: 100%; border-collapse: collapse; margin-bottom: 22px; }
        .meta-grid td { vertical-align: top; padding: 0; }
        .section-kicker {
            font-size: 7.6px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #64748B;
            font-weight: bold;
            margin-bottom: 6px;
            border-bottom: 1.5px solid #0D9488;
            display: inline-block;
            padding-bottom: 2px;
        }
        .client-name { font-size: 12px; font-weight: bold; color: #0B1F3A; margin: 2px 0 3px; }
        .client-detail { font-size: 8.8px; color: #475569; line-height: 1.55; }

        .doc-meta-table { width: 100%; border-collapse: collapse; font-size: 8.8px; margin-top: 2px; }
        .doc-meta-table td { padding: 3.5px 0; border-bottom: 0.6px solid #F1F5F9; vertical-align: top; }
        .doc-meta-table tr:last-child td { border-bottom: none; }
        .doc-meta-table .m-lbl { color: #64748B; width: 38%; white-space: nowrap; }
        .doc-meta-table .m-val { color: #0F172A; font-weight: bold; text-align: right; white-space: nowrap; }

        /* Editorial line items table */
        table.items { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.items th {
            background: #F1F5F9;
            color: #334155;
            font-size: 7.7px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            padding: 9px 10px;
            border-top: 1px solid #CBD5E1;
            border-bottom: 1.5px solid #0B1F3A;
            text-align: left;
        }
        table.items td {
            padding: 12px 10px;
            border-bottom: 0.8px solid #E2E8F0;
            vertical-align: top;
            font-size: 9.2px;
        }
        .item-title { font-size: 10px; font-weight: bold; color: #0B1F3A; }
        .item-sub { font-size: 8.3px; color: #64748B; margin-top: 3px; line-height: 1.45; }
        .right { text-align: right; }
        .center { text-align: center; }

        /* Totals right-aligned */
        table.totals-wrap { width: 100%; border-collapse: collapse; margin-top: 4px; margin-bottom: 18px; }
        table.totals-wrap td { vertical-align: top; }
        table.totals { width: 100%; border-collapse: collapse; font-size: 9px; }
        table.totals td { padding: 4.5px 6px; border-bottom: 0.6px solid #F1F5F9; }
        table.totals .t-lbl { color: #64748B; }
        table.totals .t-val { text-align: right; color: #0F172A; font-weight: bold; white-space: nowrap; }
        table.totals .grand td {
            padding-top: 8px;
            padding-bottom: 8px;
            border-top: 1.5px solid #0B1F3A;
            border-bottom: 2px solid #0D9488;
            background: #F8FAFC;
            font-size: 11px;
            color: #0B1F3A;
            font-weight: bold;
        }

        .terbilang-strip {
            border-left: 3px solid {{ $accentHex }};
            background: #F8FAFC;
            padding: 8px 12px;
            font-size: 8.8px;
            color: #334155;
            margin-bottom: 16px;
        }
        .terbilang-strip strong { color: #0B1F3A; font-style: italic; }

        .notes-card {
            border: 0.8px solid #E2E8F0;
            background: #FFFFFF;
            padding: 9px 12px;
            font-size: 8.6px;
            color: #475569;
            margin-bottom: 20px;
            border-radius: 4px;
        }

        /* Signature & verification block */
        table.sign-row { width: 100%; border-collapse: collapse; margin-top: 26px; page-break-inside: avoid; }
        table.sign-row td { vertical-align: top; }
        .verify-card {
            background: #F8FAFC;
            border: 0.8px solid #E2E8F0;
            border-radius: 5px;
            padding: 10px 13px;
            font-size: 8px;
            color: #475569;
            line-height: 1.55;
        }
        .verify-title { font-size: 7.5px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.8px; color: #0B1F3A; margin-bottom: 3px; }
        .sig-box { text-align: center; font-size: 9px; color: #334155; }
        .sig-stamp {
            display: inline-block;
            margin: 12px auto 8px;
            padding: 6px 14px;
            border: 1.4px solid {{ $accentHex }};
            color: {{ $accentHex }};
            font-size: 8px;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
            border-radius: 4px;
            background: {{ $badgeBg }};
        }
        .sig-line { font-weight: bold; color: #0B1F3A; border-top: 1px solid #94A3B8; display: inline-block; padding-top: 4px; min-width: 145px; font-size: 9.2px; }
        .sig-role { font-size: 7.8px; color: #64748B; margin-top: 1px; }

        /* Anchored bottom footer */
        .page-footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 9px 17mm 10px 17mm;
            background: #F8FAFC;
            border-top: 1px solid #E2E8F0;
            font-size: 7.6px;
            color: #64748B;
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
    @elseif($isCancelled)
        <div class="watermark">BATAL</div>
    @endif

    <table class="top-rail">
        <tr>
            <td style="width: 68%; background: #0B1F3A;">&nbsp;</td>
            <td style="width: 32%; background: #0D9488;">&nbsp;</td>
        </tr>
    </table>

    <div class="page-pad">
        <!-- Brand Header -->
        <table class="brand-table">
            <tr>
                <td style="width: 56%; vertical-align: top;">
                    <table style="border-collapse: collapse;">
                        <tr>
                            @if($aplikaLogoUri)
                                <td style="padding-right: 11px; vertical-align: middle;">
                                    <img src="{{ $aplikaLogoUri }}" alt="Aplika" class="logo-img">
                                </td>
                            @endif
                            <td style="vertical-align: middle;">
                                <div class="brand-name">Aplika</div>
                                <div class="brand-tag">Portal Sekolah</div>
                                <div class="brand-desc">Platform Manajemen &amp; Administrasi Sekolah Indonesia</div>
                            </td>
                        </tr>
                    </table>
                </td>
                <td style="width: 44%; vertical-align: top; text-align: right;">
                    <div class="doc-label">{{ $docTitle }}</div>
                    <div class="doc-number">{{ $invoice->invoice_number }}</div>
                    <span class="status-badge">{{ $stampLabel }}</span>
                </td>
            </tr>
        </table>

        <div class="divider-soft"></div>

        <!-- Hero Summary Band -->
        <table class="hero-band">
            <tr>
                <td style="width: 34%;">
                    <div class="hero-kicker">Paket Layanan</div>
                    <div class="hero-val-sm">{{ $plan?->name ?? '-' }} &middot; {{ $invoice->billing_cycle->label() }}</div>
                </td>
                <td style="width: 32%; border-left: 1px solid #1E3A5F;">
                    <div class="hero-kicker">Periode Aktif</div>
                    <div class="hero-val-sm">{{ $invoice->period_start?->format('d/m/Y') ?? '-' }} &ndash; {{ $invoice->period_end?->format('d/m/Y') ?? '-' }}</div>
                </td>
                <td style="width: 34%; border-left: 1px solid #1E3A5F;">
                    <div class="hero-amount-label">{{ $isPaid ? 'Total Telah Dibayar' : 'Total Tagihan' }}</div>
                    <div class="hero-amount">Rp {{ number_format((float) $invoice->amount, 0, ',', '.') }}</div>
                </td>
            </tr>
        </table>

        <!-- Client & Metadata -->
        <table class="meta-grid">
            <tr>
                <td style="width: 52%; padding-right: 18px;">
                    <div class="section-kicker">Ditagihkan Kepada</div>
                    <div class="client-name">{{ $school?->name ?? '-' }}</div>
                    <div class="client-detail">
                        @if($school?->npsn_or_code)
                            NPSN / Kode Sekolah: <strong>{{ $school->npsn_or_code }}</strong><br>
                        @endif
                        @if($school?->address)
                            {{ $school->address }}<br>
                        @endif
                        @if($school?->email || $school?->phone)
                            {{ implode('  ·  ', array_filter([$school->email, $school->phone])) }}
                        @endif
                    </div>
                </td>
                <td style="width: 48%; padding-left: 14px; border-left: 1px solid #E2E8F0;">
                    <div class="section-kicker">Rincian Dokumen</div>
                    <table class="doc-meta-table">
                        <tr>
                            <td class="m-lbl">Nomor Dokumen</td>
                            <td class="m-val">{{ $invoice->invoice_number }}</td>
                        </tr>
                        <tr>
                            <td class="m-lbl">Tanggal Terbit</td>
                            <td class="m-val">{{ IndonesianFormat::date($invoice->created_at) }}</td>
                        </tr>
                        <tr>
                            <td class="m-lbl">Masa Layanan</td>
                            <td class="m-val">{{ IndonesianFormat::date($invoice->period_start) }}</td>
                        </tr>
                        <tr>
                            <td class="m-lbl">Berakhir Pada</td>
                            <td class="m-val">{{ IndonesianFormat::date($invoice->period_end) }}</td>
                        </tr>
                        @if($paidDateLabel)
                            <tr>
                                <td class="m-lbl">Diverifikasi Lunas</td>
                                <td class="m-val" style="color: #0D9488;">{{ $paidDateLabel }}</td>
                            </tr>
                        @endif
                    </table>
                </td>
            </tr>
        </table>

        <!-- Line Items -->
        <table class="items">
            <thead>
            <tr>
                <th class="center" style="width: 36px;">No</th>
                <th>Deskripsi Layanan</th>
                <th style="width: 18%;">Siklus</th>
                <th class="center" style="width: 10%;">Qty</th>
                <th class="right" style="width: 22%;">Jumlah</th>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td class="center" style="color: #64748B;">01</td>
                <td>
                    <div class="item-title">Langganan Aplika Portal Sekolah — Paket {{ $plan?->name ?? '-' }}</div>
                    <div class="item-sub">
                        Akses operasional sekolah multi-pengguna (Akademik, Absensi, Nilai &amp; Rapor, Keuangan SPP, Surat-Menyurat, PPDB Mandiri, dan Inventaris).<br>
                        Periode layanan: <strong>{{ $invoice->period_start?->format('d/m/Y') ?? '-' }}</strong> s/d <strong>{{ $invoice->period_end?->format('d/m/Y') ?? '-' }}</strong>.
                    </div>
                </td>
                <td style="color: #334155;">{{ $invoice->billing_cycle->label() }}</td>
                <td class="center" style="color: #334155;">1</td>
                <td class="right" style="font-weight: bold; color: #0B1F3A;">Rp {{ number_format((float) $invoice->amount, 0, ',', '.') }}</td>
            </tr>
            </tbody>
        </table>

        <!-- Right-aligned Totals -->
        <table class="totals-wrap">
            <tr>
                <td style="width: 54%; padding-right: 18px;">
                    <div class="terbilang-strip">
                        <span style="text-transform: uppercase; font-size: 7.4px; letter-spacing: 0.7px; color: #64748B; display: block; margin-bottom: 2px;">Terbilang</span>
                        <strong>{{ IndonesianFormat::terbilang((float) $invoice->amount) }}</strong>
                    </div>
                </td>
                <td style="width: 46%;">
                    <table class="totals">
                        <tr>
                            <td class="t-lbl">Subtotal Layanan</td>
                            <td class="t-val">Rp {{ number_format((float) $invoice->amount, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="t-lbl">Diskon / Penyesuaian</td>
                            <td class="t-val">Rp 0</td>
                        </tr>
                        <tr class="grand">
                            <td>{{ $isPaid ? 'TOTAL DIBAYAR' : 'TOTAL TAGIHAN' }}</td>
                            <td style="text-align: right;">Rp {{ number_format((float) $invoice->amount, 0, ',', '.') }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        @if(! empty($invoice->notes))
            <div class="notes-card">
                <strong style="color: #0B1F3A;">Catatan:</strong> {{ $invoice->notes }}
            </div>
        @endif

        @php
            $billingPay = config('aplika.billing_payment', []);
            $hasAplikaBank = ! $isPaid && ! $isCancelled && ! empty($billingPay['account_number']);
        @endphp
        @if($hasAplikaBank)
            <div class="notes-card" style="border-left: 3px solid #0B1F3A; background: #F8FAFC;">
                <strong style="color: #0B1F3A;">Rekening Pembayaran Resmi Aplika:</strong>
                Bank <strong>{{ $billingPay['bank_name'] ?? '-' }}</strong>
                &middot; No. Rekening: <strong style="color: #0B1F3A; font-size: 9.6px;">{{ $billingPay['account_number'] }}</strong>
                @if(! empty($billingPay['account_holder']))
                    &middot; a.n. <strong>{{ $billingPay['account_holder'] }}</strong>
                @endif
                @if(! empty($billingPay['instructions']))
                    <div style="margin-top: 3px; color: #475569;">{{ $billingPay['instructions'] }}</div>
                @endif
            </div>
        @endif

        <!-- Verification & Signature -->
        <table class="sign-row">
            <tr>
                <td style="width: 58%; padding-right: 22px;">
                    <div class="verify-card">
                        <table style="width: 100%; border-collapse: collapse;">
                            <tr>
                                @if($qrDataUri)
                                    <td style="width: 78px; vertical-align: middle; padding-right: 10px;">
                                        <img src="{{ $qrDataUri }}" alt="QR Verifikasi" style="width: 70px; height: 70px; display: block; border: 1px solid #CBD5E1; padding: 2px; background: #FFFFFF;">
                                    </td>
                                @endif
                                <td style="vertical-align: middle;">
                                    <div class="verify-title">Verifikasi Keaslian Online (Anti-Pemalsuan)</div>
                                    @if($isPaid)
                                        Pindai QR untuk mencocokkan <strong>nominal resmi &amp; status LUNAS</strong> langsung di server Aplika.
                                    @elseif($isCancelled)
                                        Dokumen ini telah dibatalkan. Pindai QR untuk melihat status terbaru di server Aplika.
                                    @else
                                        Pindai QR untuk memverifikasi tagihan resmi ini sebelum melakukan transfer pembayaran.
                                    @endif
                                    <div style="margin-top: 5px; padding-top: 4px; border-top: 0.6px dashed #CBD5E1; color: #64748B; font-size: 7.4px;">
                                        HMAC-SHA256: <strong style="color: #0B1F3A;">{{ $refHash }}</strong>
                                    </div>
                                </td>
                            </tr>
                        </table>
                    </div>
                </td>
                <td style="width: 42%;" class="sig-box">
                    <div>{{ IndonesianFormat::date($invoice->paid_at ?? $invoice->created_at) }}</div>
                    <div style="margin-top: 1px;">Diterbitkan oleh,</div>
                    <div>
                        <span class="sig-stamp">{{ $isPaid ? 'TERVERIFIKASI · LUNAS' : ($isCancelled ? 'DIBATALKAN' : 'OFFICIAL BILLING') }}</span>
                    </div>
                    <div style="margin-top: 10px;">
                        <span class="sig-line">Tim Billing Aplika</span>
                        <div class="sig-role">Aplika Portal Sekolah</div>
                    </div>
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
                <td><strong>Aplika Portal Sekolah</strong> &middot; Dokumen diterbitkan otomatis oleh sistem</td>
                <td style="text-align: right;">Dicetak {{ IndonesianFormat::dateTime(now()) }} &middot; Ref {{ $refHash }}</td>
            </tr>
        </table>
    </div>
</body>
</html>
