<?php

declare(strict_types=1);

namespace App\Domain\OnCall;

/**
 * A weekly window such as "Friday 5:00 PM - Monday 8:00 AM" (schedule type 4).
 *
 * OpenAnswer stores each end as the day number followed by HHMM (Friday 17:00 = 51700);
 * an end day earlier in the week than the start gets 7 added (Monday after Friday = 80800).
 */
final readonly class DayRange
{
    /**
     * @param  string  $startTime  "HH:MM"
     * @param  string  $endTime  "HH:MM"
     */
    public function __construct(
        public Weekday $startDay,
        public string $startTime,
        public Weekday $endDay,
        public string $endTime,
    ) {}

    public static function fromStored(int $start, int $end): ?self
    {
        $from = self::read($start, 7);
        $to = self::read($end, 14);

        if ($from === null || $to === null) {
            return null;
        }

        return new self($from[0], $from[1], Weekday::from($to[0]->value), $to[1]);
    }

    /**
     * @return array{0: int, 1: int} start_day and end_day
     */
    public function stored(): array
    {
        $endDay = $this->endDay->value < $this->startDay->value ? $this->endDay->value + 7 : $this->endDay->value;

        return [
            (int) ($this->startDay->value . str_replace(':', '', $this->startTime)),
            (int) ($endDay . str_replace(':', '', $this->endTime)),
        ];
    }

    public function description(): string
    {
        return sprintf('%s %s - %s %s', $this->startDay->name, self::clock($this->startTime), $this->endDay->name, self::clock($this->endTime));
    }

    /**
     * @return array{0: Weekday, 1: string}|null
     */
    private static function read(int $value, int $maxDay): ?array
    {
        $day = intdiv($value, 10000);
        $hours = intdiv($value % 10000, 100);
        $minutes = $value % 100;

        if ($day < 1 || $day > $maxDay || $hours > 23 || $minutes > 59) {
            return null;
        }

        return [Weekday::from($day > 7 ? $day - 7 : $day), sprintf('%02d:%02d', $hours, $minutes)];
    }

    private static function clock(string $time): string
    {
        [$hours, $minutes] = array_map(intval(...), explode(':', $time));

        return sprintf('%d:%02d %s', $hours % 12 === 0 ? 12 : $hours % 12, $minutes, $hours < 12 ? 'AM' : 'PM');
    }
}
