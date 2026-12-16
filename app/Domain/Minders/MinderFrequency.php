<?php

declare(strict_types=1);

namespace App\Domain\Minders;

/**
 * How often a system minder runs (legacy system_minders.minderType).
 */
enum MinderFrequency: int
{
    case OneTime = 1;
    case Hourly = 2;
    case Daily = 3;
    case Weekly = 4;
    case Monthly = 5;

    public function label(): string
    {
        return match ($this) {
            self::OneTime => 'One time',
            self::Hourly => 'Hourly',
            self::Daily => 'Daily',
            self::Weekly => 'Weekly',
            self::Monthly => 'Monthly',
        };
    }

    /**
     * Hourly and daily minders only run on the selected days of the week.
     */
    public function usesDays(): bool
    {
        return $this === self::Hourly || $this === self::Daily;
    }
}
