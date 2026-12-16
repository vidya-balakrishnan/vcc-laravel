<?php

declare(strict_types=1);

namespace App\Domain\OnCall;

/**
 * Days as the .NET On-Call pages number them (1 = Monday … 7 = Sunday).
 */
enum Weekday: int
{
    case Monday = 1;
    case Tuesday = 2;
    case Wednesday = 3;
    case Thursday = 4;
    case Friday = 5;
    case Saturday = 6;
    case Sunday = 7;

    /**
     * The ccact_call_lists_schedules column for this day.
     */
    public function column(): string
    {
        return strtolower(substr($this->name, 0, 3));
    }

    public function short(): string
    {
        return substr($this->name, 0, 3);
    }
}
