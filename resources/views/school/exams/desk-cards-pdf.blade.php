<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kartu Meja — {{ $room->name }}</title>
    <style>
        @page { margin: 9mm 10mm; size: A4 portrait; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.2px; color: #0F172A; margin: 0; }
        .page-break { page-break-after: always; }
        table.grid { width: 100%; border-collapse: separate; border-spacing: 5mm 5mm; }
        table.grid td.cell {
            width: 50%;
            vertical-align: top;
            border: 1px dashed #94A3B8;
            padding: 4px;
            background: #FFFFFF;
        }
        .desk-card { border: 1px solid #CBD5E1; background: #FFFFFF; }
        .rail { width: 100%; border-collapse: collapse; }
        .rail td { height: 5px; padding: 0; font-size: 0; }
        .desk-body { padding: 8px 10px 9px; }
        .school-lbl { font-size: 6.8px; text-transform: uppercase; letter-spacing: 0.5px; color: #64748B; font-weight: bold; }
        .part-no { font-size: 13px; font-weight: bold; color: #0B1F3A; letter-spacing: 0.6px; margin: 3px 0 4px; }
        .student-name { font-size: 9.8px; font-weight: bold; color: #0F172A; margin-bottom: 4px; line-height: 1.25; }
        .pill-row { font-size: 7.4px; color: #334155; background: #F1F5F9; padding: 4px 7px; border-left: 3px solid #0D9488; }
        .seat-badge {
            background: #0B1F3A; color: #FFFFFF; text-align: center; padding: 4px 6px;
            font-size: 7px; text-transform: uppercase; letter-spacing: 0.5px;
        }
        .seat-badge strong { display: block; font-size: 14px; color: #5EEAD4; line-height: 1.1; }
        .mini-photo { width: 46px; height: 60px; object-fit: cover; border: 0.8px solid #CBD5E1; display: block; }
    </style>
</head>
<body>
@php
    $pages = $cards->chunk(8);
@endphp
@forelse($pages as $pageIdx => $pageCards)
    <div class="{{ $pageIdx < $pages->count() - 1 ? 'page-break' : '' }}">
        <table class="grid">
            @foreach($pageCards->chunk(2) as $row)
                <tr>
                    @foreach($row as $item)
                        @php
                            $card = $item['card'];
                            $photoUri = $item['photoDataUri'];
                        @endphp
                        <td class="cell">
                            <div class="desk-card">
                                <table class="rail">
                                    <tr>
                                        <td style="width: 68%; background: #0B1F3A;">&nbsp;</td>
                                        <td style="width: 32%; background: #0D9488;">&nbsp;</td>
                                    </tr>
                                </table>
                                <div class="desk-body">
                                    <table style="width: 100%; border-collapse: collapse;">
                                        <tr>
                                            <td style="vertical-align: top; padding-right: 6px;">
                                                <div class="school-lbl">{{ $school->name }} &middot; {{ $event->typeLabel() }}</div>
                                                <div class="part-no">{{ $card->participant_number }}</div>
                                                <div class="student-name">{{ strtoupper($card->student?->full_name ?? '-') }}</div>
                                            </td>
                                            <td style="width: 52px; vertical-align: top; text-align: right;">
                                                @if(! empty($photoUri))
                                                    <img src="{{ $photoUri }}" alt="Foto" class="mini-photo">
                                                @else
                                                    <div class="seat-badge">
                                                        KURSI
                                                        <strong>{{ $card->seat_number ?? '-' }}</strong>
                                                    </div>
                                                @endif
                                            </td>
                                        </tr>
                                    </table>
                                    <div class="pill-row" style="margin-top: 6px;">
                                        Kelas <strong>{{ $card->student?->academicClass?->name ?? '-' }}</strong>
                                        &middot; {{ $room->name }}
                                        &middot; Kursi <strong>{{ $card->seat_number ?? '-' }}</strong>
                                        @if($session)
                                            <br>{{ $session->displayLabel() }}
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </td>
                    @endforeach
                    @if($row->count() === 1)
                        <td style="width: 50%; border: none;"></td>
                    @endif
                </tr>
            @endforeach
        </table>
    </div>
@empty
    <p style="text-align: center; padding: 40px; color: #64748B;">Belum ada peserta ditempatkan di ruang &amp; sesi ini.</p>
@endforelse
</body>
</html>
