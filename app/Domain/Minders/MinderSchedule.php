<?php

declare(strict_types=1);

namespace App\Domain\Minders;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * When a system minder runs next (.NET MindersController.nextDate / calcNextDate).
 *
 * The .NET code does its arithmetic on local wall-clock times of the site's zone and
 * converts the result to UTC. This port keeps that behaviour exactly, including that a
 * past weekly or monthly minder only moves on by one period, that .NET AddMonths clamps
 * to the end of the month, that a time skipped by the spring-forward change moves one
 * hour later and that an ambiguous fall-back time is read as standard time.
 */
final class MinderSchedule
{
    public const array DAYS = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];

    /**
     * @param  DateTimeImmutable  $start  the minder's start (any zone; compared as an instant)
     * @param  list<string>  $days  selected days, e.g. ['mon', 'tue']
     *
     * @return DateTimeImmutable the next run, in UTC
     */
    public static function nextRun(MinderFrequency $frequency, DateTimeImmutable $start, int $repeatHours, array $days, DateTimeZone $zone, DateTimeImmutable $now): DateTimeImmutable
    {
        if ($frequency->usesDays() && array_intersect($days, self::DAYS) === []) {
            throw new InvalidArgumentException('Hourly and daily minders need at least one day.');
        }

        $next = self::wallClock($start, $zone);
        $current = self::wallClock($now, $zone);

        if (in_array($frequency, [MinderFrequency::OneTime, MinderFrequency::Weekly, MinderFrequency::Monthly], true)) {
            if ($next < $current) {
                $next = match ($frequency) {
                    MinderFrequency::Weekly => $next->modify('+7 days'),
                    MinderFrequency::Monthly => self::addMonth($next),
                    default => $next,
                };
            }

            return self::toUtc($next, $zone);
        }

        if ($next > $current) {
            return self::toUtc(self::onSelectedDay($next, $frequency, $repeatHours, $days, $current), $zone);
        }

        // Started in the past: today at the start time, then the next selected day.
        $next = self::onSelectedDay(self::atTimeOf($current, $next), $frequency, $repeatHours, $days, $current);

        if ($frequency === MinderFrequency::Daily || $next > $current) {
            return self::toUtc($next, $zone);
        }

        if ($current < $next->modify("+{$repeatHours} hours")) {
            while ($next < $current) {
                $next = $next->modify('+1 hour');
            }
        } else {
            $next = self::onSelectedDay($next->modify('+1 day'), $frequency, $repeatHours, $days, $current);
        }

        return self::toUtc($next, $zone);
    }

    /**
     * .NET calcNextDate: the first selected day on or after $next that is not in the past
     * (an hourly minder still inside today's window moves to the next hour instead).
     *
     * @param  list<string>  $days
     */
    private static function onSelectedDay(DateTimeImmutable $next, MinderFrequency $frequency, int $repeatHours, array $days, DateTimeImmutable $current): DateTimeImmutable
    {
        for ($guard = 0; $guard < 1000; $guard++) {
            if (! in_array(strtolower($next->format('D')), $days, true)) {
                $next = $next->modify('+1 day');

                continue;
            }

            if ($next >= $current) {
                return $next;
            }

            if ($frequency === MinderFrequency::Hourly && $current < $next->modify("+{$repeatHours} hours")) {
                while ($next < $current) {
                    $next = $next->modify('+1 hour');
                }

                return $next;
            }

            $next = $next->modify('+1 day');
        }

        throw new InvalidArgumentException('No next run could be found for this minder.');
    }

    /**
     * The local wall-clock time, held in a zone-less (UTC) value so arithmetic is on the clock face, like .NET.
     */
    private static function wallClock(DateTimeImmutable $moment, DateTimeZone $zone): DateTimeImmutable
    {
        return new DateTimeImmutable($moment->setTimezone($zone)->format('Y-m-d H:i:s'), new DateTimeZone('UTC'));
    }

    private static function atTimeOf(DateTimeImmutable $day, DateTimeImmutable $time): DateTimeImmutable
    {
        return $day->setTime((int) $time->format('H'), (int) $time->format('i'), (int) $time->format('s'));
    }

    /**
     * .NET AddMonths(1): same day next month, or that month's last day.
     */
    private static function addMonth(DateTimeImmutable $value): DateTimeImmutable
    {
        $first = $value->modify('first day of next month');
        $day = min((int) $value->format('j'), (int) $first->format('t'));

        return $first->setDate((int) $first->format('Y'), (int) $first->format('n'), $day);
    }

    /**
     * .NET convertLocalTimeToUtc: a skipped local time moves one hour later; an ambiguous one is standard time.
     */
    private static function toUtc(DateTimeImmutable $wallClock, DateTimeZone $zone): DateTimeImmutable
    {
        $utc = new DateTimeZone('UTC');
        $text = $wallClock->format('Y-m-d H:i:s');
        $candidates = [];

        foreach (self::offsetsAround($wallClock, $zone) as $offset) {
            $instant = $wallClock->modify(sprintf('%+d seconds', -$offset));

            if ($instant->setTimezone($zone)->format('Y-m-d H:i:s') === $text) {
                $candidates[$offset] = $instant;
            }
        }

        if ($candidates === []) {
            return self::toUtc($wallClock->modify('+1 hour'), $zone);
        }

        // Ambiguous: the standard offset is the smaller one.
        ksort($candidates);

        return reset($candidates)->setTimezone($utc);
    }

    /**
     * @return list<int> the zone's UTC offsets (seconds) around this wall-clock time
     */
    private static function offsetsAround(DateTimeImmutable $wallClock, DateTimeZone $zone): array
    {
        $offsets = [];

        foreach (['-1 day', '+0 hours', '+1 day'] as $shift) {
            $offsets[] = $zone->getOffset($wallClock->modify($shift));
        }

        return array_values(array_unique($offsets));
    }
}
