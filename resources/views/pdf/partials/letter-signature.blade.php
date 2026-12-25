@php
    use App\Support\IndonesianFormat;
    $city = $school->resolvedCity();
    $letterDate = IndonesianFormat::date($letter->letter_date);
    $signatoryTitle = $letter->signatory_title ?: ($school->signatory_title ?: 'Kepala Sekolah');
    $signatoryName = $letter->signatory_name ?: ($school->signatory_name ?: $school->name);
    $signatoryNip = $letter->signatory_nip ?: $school->signatory_nip;
    $showDigital = (bool) ($letter->show_digital_signature ?? false);
    $hasDigitalSig = $showDigital && ! empty($signatureDataUri);
    $hasStamp = $showDigital && ! empty($stampDataUri);
    $showPhoto = (bool) ($letter->show_photo_box ?? false);
    $showQr = (bool) ($letter->show_qr ?? false) && ! empty($qrDataUri);
    $showDateInSign = (bool) ($showDateInSign ?? true);
    $showCc = (bool) ($letter->show_cc ?? false) && trim((string) ($letter->cc_text ?? '')) !== '';
@endphp

<table style="width: 100%; border-collapse: collapse; page-break-inside: avoid; margin-top: 22px;">
    <tr>
        <td style="width: 54%; vertical-align: bottom; padding-right: 12px;">
            <table style="border-collapse: collapse;">
                <tr>
                    @if($showPhoto)
                        <td style="vertical-align: bottom; padding-right: 14px;">
                            @if(! empty($studentPhotoDataUri))
                                <div class="photo-box-3x4" style="width: 30mm; height: 40mm; border: 1px solid #334155; padding: 0; overflow: hidden;">
                                    <img src="{{ $studentPhotoDataUri }}" alt="Pas Foto" style="width: 30mm; height: 40mm; object-fit: cover; display: block;">
                                </div>
                            @else
                                <div class="photo-box-3x4" style="width: 30mm; height: 40mm; border: 1px dashed #334155; text-align: center; font-size: 8.5pt; color: #475569; padding-top: 14mm;">
                                    Pas Foto<br>3 &times; 4
                                </div>
                            @endif
                        </td>
                    @endif
                    @if($showQr)
                        <td style="vertical-align: bottom;">
                            <div class="qr-verify-box" style="text-align: center; font-family: DejaVu Sans, sans-serif; font-size: 6.8pt; color: #334155;">
                                <img src="{{ $qrDataUri }}" alt="QR Verifikasi" style="width: 66px; height: 66px; display: block; margin: 0 auto 2px; border: 1px solid #CBD5E1; padding: 2px;">
                                <div style="font-weight: bold;">Verifikasi Surat</div>
                                <div>{{ $letter->verification_code }}</div>
                            </div>
                        </td>
                    @endif
                </tr>
            </table>
        </td>
        <td style="width: 46%; vertical-align: top; text-align: left; padding-left: 14px;">
            <div style="font-size: 11pt; line-height: 1.4;">
                @if($showDateInSign)
                    <div>{{ $city ? $city.', ' : '' }}{{ $letterDate }}</div>
                @endif
                <div>{{ $signatoryTitle }},</div>

                @if($hasDigitalSig || $hasStamp)
                    <div class="sig-overlay-wrap" style="position: relative; height: 74px; width: 185px; margin: 2px 0;">
                        @if($hasStamp)
                            <img src="{{ $stampDataUri }}" alt="Stempel" class="sig-stamp-img" style="position: absolute; left: -10px; top: 0; width: 74px; height: 74px; opacity: 0.85;">
                        @endif
                        @if($hasDigitalSig)
                            <img src="{{ $signatureDataUri }}" alt="Tanda Tangan" class="sig-hand-img" style="position: absolute; left: 18px; top: 8px; max-width: 145px; max-height: 60px;">
                        @endif
                    </div>
                @else
                    <div style="height: 68px;"></div>
                @endif

                <div class="sig-name" style="font-weight: bold; text-decoration: underline;">{{ $signatoryName }}</div>
                @if(! empty($signatoryNip))
                    <div style="font-size: 10pt; color: #111827;">NIP. {{ $signatoryNip }}</div>
                @endif
            </div>
        </td>
    </tr>
</table>

@if($showCc)
    <div style="margin-top: 22px; font-size: 9.2pt; line-height: 1.4; color: #1F2937; page-break-inside: avoid;">
        <div style="font-weight: bold; text-decoration: underline; margin-bottom: 2px;">Tembusan:</div>
        <div style="white-space: pre-line;">{{ trim((string) $letter->cc_text) }}</div>
    </div>
@endif
