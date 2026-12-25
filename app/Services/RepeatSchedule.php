<?php

namespace App\Services;

use Carbon\CarbonInterface;

/** Works out the next date of something that repeats (recurring rules and bills). */
class RepeatSchedule
{
    /**
     * @param  int|null  $day  the day of the month it was set up for, e.g. 31. Short months use their last day.
     */
    public static function next(CarbonInterface $date, string $frequency, ?int $day = null): CarbonInterface
    {
        return match ($frequency) {
            'daily' => $date->copy()->addDay(),
            'weekly' => $date->copy()->addWeek(),
            'monthly' => self::onDay($date->copy()->startOfMonth()->addMonth(), $day ?? $date->day),
            'yearly' => self::onDay($date->copy()->startOfMonth()->addYear(), $day ?? $date->day),
        };
    }

    private static function onDay(CarbonInterface $month, int $day): CarbonInterface
    {
        return $month->setDay(min($day, $month->daysInMonth));
    }
}
