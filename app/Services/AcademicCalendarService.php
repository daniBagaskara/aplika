<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\School;
use App\Models\SchoolHoliday;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class AcademicCalendarService
{
    /**
     * Returns holiday/non-working day reason for a specific date and target ('student' or 'teacher').
     *
     * @return array{is_day_off:bool, label:?string, holiday:?SchoolHoliday}
     */
    public function dayStatus(School $school, CarbonInterface $date, string $targetType = Attendance::TARGET_STUDENT): array
    {
        $dateStr = $date->toDateString();

        $holiday = SchoolHoliday::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->where('is_day_off', true)
            ->whereIn('target_scope', [SchoolHoliday::SCOPE_ALL, $targetType])
            ->where('start_date', '<=', $dateStr)
            ->where('end_date', '>=', $dateStr)
            ->orderBy('start_date')
            ->first();

        if ($holiday !== null) {
            return [
                'is_day_off' => true,
                'label' => $holiday->title,
                'holiday' => $holiday,
            ];
        }

        $schoolDays = $school->effectiveSchoolDays($targetType);
        if (! in_array((int) $date->dayOfWeekIso, $schoolDays, true)) {
            $dayNames = [
                1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis',
                5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu',
            ];

            return [
                'is_day_off' => true,
                'label' => 'Hari Libur Pekanan ('.($dayNames[(int) $date->dayOfWeekIso] ?? 'Akhir Pekan').')',
                'holiday' => null,
            ];
        }

        return [
            'is_day_off' => false,
            'label' => null,
            'holiday' => null,
        ];
    }

    /**
     * Returns all effective (non-holiday, operational) date strings (Y-m-d) between start and end inclusive.
     *
     * @return array<int, string>
     */
    public function effectiveDatesBetween(
        School $school,
        CarbonInterface $start,
        CarbonInterface $end,
        string $targetType = Attendance::TARGET_STUDENT
    ): array {
        if ($end->lt($start)) {
            return [];
        }

        // Safety cap against unbounded date-range loops (max 366 days)
        $cursor = Carbon::parse($start->toDateString());
        $last = Carbon::parse($end->toDateString());
        if ($cursor->diffInDays($last) > 366) {
            $last = $cursor->copy()->addDays(366);
        }

        $schoolDays = $school->effectiveSchoolDays($targetType);
        $holidays = SchoolHoliday::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->where('is_day_off', true)
            ->whereIn('target_scope', [SchoolHoliday::SCOPE_ALL, $targetType])
            ->where('start_date', '<=', $last->toDateString())
            ->where('end_date', '>=', $cursor->toDateString())
            ->get();

        $dates = [];

        while ($cursor->lte($last)) {
            if (in_array((int) $cursor->dayOfWeekIso, $schoolDays, true)) {
                $isHoliday = $holidays->contains(
                    fn (SchoolHoliday $h) => $cursor->between($h->start_date, $h->end_date)
                );
                if (! $isHoliday) {
                    $dates[] = $cursor->toDateString();
                }
            }
            $cursor->addDay();
        }

        return $dates;
    }

    /**
     * @return Collection<int, SchoolHoliday>
     */
    public function upcomingEvents(School $school, string $targetType = Attendance::TARGET_STUDENT, int $limit = 5): Collection
    {
        return SchoolHoliday::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->whereIn('target_scope', [SchoolHoliday::SCOPE_ALL, $targetType])
            ->where('end_date', '>=', now()->toDateString())
            ->orderBy('start_date')
            ->limit($limit)
            ->get();
    }
}
