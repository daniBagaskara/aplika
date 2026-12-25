<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class IndonesianFormat
{
    /**
     * @var array<int, string>
     */
    private const MONTHS = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public static function date(CarbonInterface|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $carbon = $value instanceof CarbonInterface ? $value : Carbon::parse($value);
        $month = self::MONTHS[(int) $carbon->month] ?? $carbon->format('F');

        return sprintf('%d %s %d', $carbon->day, $month, $carbon->year);
    }

    public static function dateTime(CarbonInterface|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $carbon = $value instanceof CarbonInterface ? $value : Carbon::parse($value);

        return self::date($carbon).' pukul '.$carbon->format('H:i').' WIB';
    }

    public static function cityFromAddress(?string $address, string $fallback = ''): string
    {
        if (empty($address)) {
            return $fallback;
        }

        $parts = array_values(array_filter(array_map('trim', explode(',', $address))));
        if (count($parts) === 0) {
            return $fallback;
        }

        $last = end($parts);
        // Remove postal code if trailing
        $cleaned = trim((string) preg_replace('/\b\d{5}\b/', '', $last));
        $cleaned = trim((string) preg_replace('/^(Kota|Kab\.?|Kabupaten)\s+/i', '', $cleaned));

        return $cleaned !== '' ? $cleaned : $fallback;
    }

    public static function terbilang(float|int $amount): string
    {
        $number = (int) round(abs($amount));
        if ($number === 0) {
            return 'Nol Rupiah';
        }

        return trim(self::spellNumber($number)).' Rupiah';
    }

    private static function spellNumber(int $n): string
    {
        $words = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];

        return match (true) {
            $n < 12 => $words[$n],
            $n < 20 => self::spellNumber($n - 10).' Belas',
            $n < 100 => self::spellNumber(intdiv($n, 10)).' Puluh '.self::spellNumber($n % 10),
            $n < 200 => 'Seratus '.self::spellNumber($n - 100),
            $n < 1000 => self::spellNumber(intdiv($n, 100)).' Ratus '.self::spellNumber($n % 100),
            $n < 2000 => 'Seribu '.self::spellNumber($n - 1000),
            $n < 1000000 => self::spellNumber(intdiv($n, 1000)).' Ribu '.self::spellNumber($n % 1000),
            $n < 1000000000 => self::spellNumber(intdiv($n, 1000000)).' Juta '.self::spellNumber($n % 1000000),
            $n < 1000000000000 => self::spellNumber(intdiv($n, 1000000000)).' Miliar '.self::spellNumber($n % 1000000000),
            default => self::spellNumber(intdiv($n, 1000000000000)).' Triliun '.self::spellNumber($n % 1000000000000),
        };
    }
}
