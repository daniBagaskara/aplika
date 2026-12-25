<?php

namespace App\Enums;

enum BillingCycle: string
{
    case Monthly = 'monthly';
    case Semester = 'semester';
    case Annual = 'annual';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Bulanan (1 Bulan)',
            self::Semester => 'Semesteran (6 Bulan)',
            self::Annual => 'Tahunan (12 Bulan)',
        };
    }

    public function months(): int
    {
        return match ($this) {
            self::Monthly => 1,
            self::Semester => 6,
            self::Annual => 12,
        };
    }
}
