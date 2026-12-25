@php
    $showLogo = ($showLogo ?? true) && ! empty($logoDataUri);
    $secondaryLogoDataUri = $secondaryLogoDataUri ?? null;
    $showSecondaryLogo = ($showLogo ?? true) && ! empty($secondaryLogoDataUri);
    $compact = (bool) ($compact ?? false);

    $parentInst = trim((string) ($school->parent_institution ?: ''));
    $kopTitle = trim((string) ($school->letterhead_title ?: ''));
    $kopSchoolName = strtoupper((string) $school->name);

    // Row 1: Parent institution / Yayasan / Dinas
    $row1 = '';
    if ($parentInst !== '' && strtoupper($parentInst) !== $kopSchoolName) {
        $row1 = strtoupper($parentInst);
    } elseif ($kopTitle !== '' && strtoupper($kopTitle) !== $kopSchoolName) {
        $row1 = strtoupper($kopTitle);
    }

    // Row 3: Accreditation + NPSN / NSS
    $idParts = array_filter([
        $school->accreditation ? 'Akreditasi: '.$school->accreditation : null,
        $school->npsn_or_code ? 'NPSN: '.$school->npsn_or_code : null,
        $school->nss ? 'NSS: '.$school->nss : null,
    ]);

    // Row 4: Full address, phone, email, website
    $addrText = trim((string) ($school->letterhead_subtitle ?: $school->address));
    $contactParts = array_filter([
        $school->phone ? 'Telp. '.$school->phone : null,
        $school->email ? 'Email: '.$school->email : null,
        $school->website ? 'Web: '.$school->website : null,
    ]);

    $logoColWidth = $compact ? '54px' : '74px';
    $logoMaxSize = $compact ? '46px' : '64px';
    $hasAnySide = $showLogo || $showSecondaryLogo;
@endphp
<div class="kop-wrap" style="border-bottom: 3px solid #000000; padding-bottom: 2px; margin-bottom: {{ $compact ? '10px' : '16px' }};">
    <div class="kop-inner" style="border-bottom: 1px solid #000000; padding-bottom: {{ $compact ? '6px' : '8px' }};">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                @if($hasAnySide)
                    <td style="width: {{ $logoColWidth }}; vertical-align: middle; text-align: center; padding-right: 6px;">
                        @if($showLogo)
                            <img src="{{ $logoDataUri }}" alt="Logo" style="max-width: {{ $logoMaxSize }}; max-height: {{ $logoMaxSize }};">
                        @endif
                    </td>
                @endif
                <td style="vertical-align: middle; text-align: center; padding: 0 4px;">
                    @if($row1 !== '')
                        <div style="font-size: {{ $compact ? '9.5px' : '11.5pt' }}; font-weight: bold; letter-spacing: 0.4px; color: #000000; line-height: 1.25;">
                            {{ $row1 }}
                        </div>
                    @endif
                    <div style="font-size: {{ $compact ? '13px' : '15.5pt' }}; font-weight: bold; letter-spacing: 0.4px; color: #000000; line-height: 1.22;">
                        {{ $kopSchoolName }}
                    </div>
                    @if(count($idParts) > 0)
                        <div style="font-size: {{ $compact ? '7.8px' : '9pt' }}; font-weight: bold; color: #111827; margin-top: 1px; line-height: 1.28;">
                            {{ implode('  •  ', $idParts) }}
                        </div>
                    @endif
                    @if($addrText !== '')
                        <div style="font-size: {{ $compact ? '7.5px' : '9pt' }}; color: #1F2937; margin-top: 1px; line-height: 1.3;">
                            {{ $addrText }}
                        </div>
                    @endif
                    @if(count($contactParts) > 0)
                        <div style="font-size: {{ $compact ? '7.2px' : '8.5pt' }}; color: #374151; margin-top: 1px; line-height: 1.28;">
                            {{ implode('  |  ', $contactParts) }}
                        </div>
                    @endif
                </td>
                @if($hasAnySide)
                    <td style="width: {{ $logoColWidth }}; vertical-align: middle; text-align: center; padding-left: 6px;">
                        @if($showSecondaryLogo)
                            <img src="{{ $secondaryLogoDataUri }}" alt="Logo Kedua" style="max-width: {{ $logoMaxSize }}; max-height: {{ $logoMaxSize }};">
                        @endif
                    </td>
                @endif
            </tr>
        </table>
    </div>
</div>
