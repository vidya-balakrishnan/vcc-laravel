<?php

declare(strict_types=1);

namespace App\Application\DTOs\OnCall;

use App\Domain\OnCall\DayRange;
use App\Domain\OnCall\ScheduleType;
use App\Domain\OnCall\Weekday;
use DateTimeImmutable;

/**
 * When an on-call list applies and who is called, in order (ccact_call_lists_schedules).
 */
final readonly class Schedule
{
    /**
     * @param  list<int>  $employeeIds
     * @param  list<Weekday>  $days
     * @param  ?string  $startTime  "HH:MM"
     * @param  ?string  $startDate  "Y-m-d H:i"
     */
    public function __construct(
        public int $id,
        public int $listId,
        public int $didId,
        public ScheduleType $type,
        public array $employeeIds,
        public array $days = [],
        public ?string $startTime = null,
        public ?string $endTime = null,
        public ?string $startDate = null,
        public ?string $endDate = null,
        public ?DayRange $dayRange = null,
    ) {}

    /**
     * The heading .NET showed for the schedule (loadOnCallLists).
     */
    public function description(): string
    {
        return match ($this->type) {
            ScheduleType::Always => 'Default (all the time)',
            ScheduleType::Days => trim(implode(', ', array_map(static fn(Weekday $day): string => $day->short(), $this->days)) . ' ' . self::times($this->startTime, $this->endTime)),
            ScheduleType::DateRange => self::date($this->startDate) . ' - ' . self::date($this->endDate),
            ScheduleType::DayRange => $this->dayRange?->description() ?? 'Day range not set',
        };
    }

    private static function times(?string $start, ?string $end): string
    {
        return $start !== null && $end !== null ? self::date("2000-01-01 {$start}", 'g:i A') . ' - ' . self::date("2000-01-01 {$end}", 'g:i A') : '';
    }

    private static function date(?string $value, string $format = 'M j, Y g:i A'): string
    {
        $date = $value !== null ? DateTimeImmutable::createFromFormat('Y-m-d H:i', $value) : false;

        return $date !== false ? $date->format($format) : 'not set';
    }
}
