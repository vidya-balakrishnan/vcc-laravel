<?php

declare(strict_types=1);

use App\Domain\Minders\MinderFrequency;
use App\Domain\Minders\MinderSchedule;

/*
| Ported from .NET MindersController.nextDate / calcNextDate. Times below are wall-clock
| times in US/Eastern; "now" is fixed so every case is deterministic.
*/

$eastern = new DateTimeZone('America/New_York');
$utc = fn(string $local): DateTimeImmutable => (new DateTimeImmutable($local, $eastern))->setTimezone(new DateTimeZone('UTC'));
$next = fn(MinderFrequency $frequency, string $start, string $now, array $days = [], int $repeatHours = 0): string => MinderSchedule::nextRun(
    frequency: $frequency,
    start: $utc($start),
    repeatHours: $repeatHours,
    days: $days,
    zone: $eastern,
    now: $utc($now),
)->setTimezone($eastern)->format('D Y-m-d H:i');

$weekdays = ['mon', 'tue', 'wed', 'thu', 'fri'];

it('keeps a one-time minder at its start, even in the past', function () use ($next): void {
    expect($next(MinderFrequency::OneTime, '2026-03-04 09:00', '2026-03-01 12:00'))->toBe('Wed 2026-03-04 09:00')
        ->and($next(MinderFrequency::OneTime, '2026-03-04 09:00', '2026-03-10 12:00'))->toBe('Wed 2026-03-04 09:00');
});

it('moves a past weekly minder on by one week only, as .NET does', function () use ($next): void {
    expect($next(MinderFrequency::Weekly, '2026-03-02 09:00', '2026-03-04 12:00'))->toBe('Mon 2026-03-09 09:00')
        ->and($next(MinderFrequency::Weekly, '2026-03-02 09:00', '2026-03-20 12:00'))->toBe('Mon 2026-03-09 09:00');
});

it('moves a past monthly minder on by one month, clamping to the month end like .NET AddMonths', function () use ($next): void {
    expect($next(MinderFrequency::Monthly, '2026-01-31 09:00', '2026-02-02 12:00'))->toBe('Sat 2026-02-28 09:00')
        ->and($next(MinderFrequency::Monthly, '2026-04-15 09:00', '2026-03-01 12:00'))->toBe('Wed 2026-04-15 09:00');
});

it('runs a daily minder at its time on the next selected day', function () use ($next, $weekdays): void {
    // Later today
    expect($next(MinderFrequency::Daily, '2026-02-01 09:00', '2026-03-04 08:00', $weekdays))->toBe('Wed 2026-03-04 09:00')
        // Today's time has passed
        ->and($next(MinderFrequency::Daily, '2026-02-01 09:00', '2026-03-04 10:00', $weekdays))->toBe('Thu 2026-03-05 09:00')
        // Friday after the time: skips the weekend
        ->and($next(MinderFrequency::Daily, '2026-02-01 09:00', '2026-03-06 10:00', $weekdays))->toBe('Mon 2026-03-09 09:00')
        // Future start on an unselected day
        ->and($next(MinderFrequency::Daily, '2026-03-07 09:00', '2026-03-04 10:00', $weekdays))->toBe('Mon 2026-03-09 09:00');
});

it('repeats an hourly minder every hour within its window', function () use ($next, $weekdays): void {
    // Inside the 08:00 + 4h window: next whole hour from the start time
    expect($next(MinderFrequency::Hourly, '2026-02-01 08:00', '2026-03-04 10:30', $weekdays, 4))->toBe('Wed 2026-03-04 11:00')
        // After the window: tomorrow at the start time
        ->and($next(MinderFrequency::Hourly, '2026-02-01 08:00', '2026-03-04 13:00', $weekdays, 4))->toBe('Thu 2026-03-05 08:00')
        // Before today's start
        ->and($next(MinderFrequency::Hourly, '2026-02-01 08:00', '2026-03-04 07:00', $weekdays, 4))->toBe('Wed 2026-03-04 08:00')
        // Friday evening: Monday morning
        ->and($next(MinderFrequency::Hourly, '2026-02-01 08:00', '2026-03-06 18:00', $weekdays, 4))->toBe('Mon 2026-03-09 08:00');
});

it('moves a time skipped by the spring-forward change one hour later', function () use ($next): void {
    // 2026-03-08 02:30 does not exist in US/Eastern.
    expect($next(MinderFrequency::Daily, '2026-02-01 02:30', '2026-03-07 12:00', ['sun']))->toBe('Sun 2026-03-08 03:30');
});

it('reads an ambiguous fall-back time as standard time, as .NET does', function () use ($eastern): void {
    $run = MinderSchedule::nextRun(
        frequency: MinderFrequency::Daily,
        start: new DateTimeImmutable('2026-10-01 05:30:00', new DateTimeZone('UTC')), // 01:30 EDT
        repeatHours: 0,
        days: ['sun'],
        zone: $eastern,
        now: new DateTimeImmutable('2026-10-31 12:00:00', new DateTimeZone('UTC')),
    );

    // 2026-11-01 01:30 happens twice; standard time (EST, UTC-5) is 06:30 UTC.
    expect($run->format('Y-m-d H:i e'))->toBe('2026-11-01 06:30 UTC');
});

it('refuses daily and hourly minders without days instead of looping forever', function (): void {
    MinderSchedule::nextRun(MinderFrequency::Daily, new DateTimeImmutable('2026-01-01'), 0, [], new DateTimeZone('UTC'), new DateTimeImmutable('2026-02-01'));
})->throws(InvalidArgumentException::class);

it('labels the frequencies like the .NET form', function (): void {
    expect(array_map(fn(MinderFrequency $f) => $f->label(), MinderFrequency::cases()))
        ->toBe(['One time', 'Hourly', 'Daily', 'Weekly', 'Monthly'])
        ->and(MinderFrequency::Hourly->usesDays())->toBeTrue()
        ->and(MinderFrequency::Weekly->usesDays())->toBeFalse();
});
