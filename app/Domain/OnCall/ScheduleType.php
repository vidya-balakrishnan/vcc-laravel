<?php

declare(strict_types=1);

namespace App\Domain\OnCall;

/**
 * When an on-call schedule applies (ccact_call_lists_schedules.list_type).
 */
enum ScheduleType: string
{
    case Always = '1';
    case Days = '2';
    case DateRange = '3';
    case DayRange = '4';

    public function label(): string
    {
        return match ($this) {
            self::Always => 'All the time',
            self::Days => 'On certain days, between two times',
            self::DateRange => 'Between two dates',
            self::DayRange => 'From one weekday and time to another',
        };
    }
}
