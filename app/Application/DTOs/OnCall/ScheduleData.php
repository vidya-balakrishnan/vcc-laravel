<?php

declare(strict_types=1);

namespace App\Application\DTOs\OnCall;

use App\Domain\OnCall\DayRange;
use App\Domain\OnCall\ScheduleType;
use App\Domain\OnCall\Weekday;

/**
 * A submitted schedule: only the fields of its type are set.
 */
final readonly class ScheduleData
{
    /**
     * @param  list<int>  $employeeIds  in calling order
     * @param  list<Weekday>  $days
     * @param  ?string  $startTime  "HH:MM"
     * @param  ?string  $startDate  "Y-m-d H:i"
     */
    public function __construct(
        public ScheduleType $type,
        public array $employeeIds,
        public array $days = [],
        public ?string $startTime = null,
        public ?string $endTime = null,
        public ?string $startDate = null,
        public ?string $endDate = null,
        public ?DayRange $dayRange = null,
    ) {}
}
