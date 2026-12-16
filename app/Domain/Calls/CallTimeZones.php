<?php

declare(strict_types=1);

namespace App\Domain\Calls;

use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * The time zones stored in sites.tz ("US/Eastern", "America/Chicago", …) and
 * conversions between them (.NET Globals.convertTimeZone / timeZoneLabel).
 */
final class CallTimeZones
{
    /** Legacy names used in sites.tz; not every PHP build ships these backward-compatible links. */
    private const array ALIASES = [
        'us/eastern' => 'America/New_York',
        'us/central' => 'America/Chicago',
        'us/mountain' => 'America/Denver',
        'us/arizona' => 'America/Phoenix',
        'us/pacific' => 'America/Los_Angeles',
        'us/alaska' => 'America/Anchorage',
        'us/hawaii' => 'Pacific/Honolulu',
        'canada/atlantic' => 'America/Halifax',
        'canada/newfoundland' => 'America/St_Johns',
        'canada/eastern' => 'America/Toronto',
        'canada/central' => 'America/Winnipeg',
        'canada/saskatchewan' => 'America/Regina',
        'canada/mountain' => 'America/Edmonton',
        'canada/pacific' => 'America/Vancouver',
        'gmt' => 'UTC',
        'etc/utc' => 'UTC',
    ];

    public static function zone(?string $name): ?DateTimeZone
    {
        $name = trim((string) $name);

        if ($name === '') {
            return null;
        }

        try {
            return new DateTimeZone(self::ALIASES[strtolower($name)] ?? $name);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Same zone, even under a different name ("US/Eastern" and "America/New_York").
     */
    public static function same(?string $a, ?string $b): bool
    {
        if (strcasecmp(trim((string) $a), trim((string) $b)) === 0) {
            return true;
        }

        $zoneA = self::zone($a);
        $zoneB = self::zone($b);

        if ($zoneA === null || $zoneB === null) {
            return false;
        }

        foreach (['2026-01-15 12:00', '2026-07-15 12:00', '2026-03-10 12:00', '2026-11-03 12:00'] as $moment) {
            $utc = new DateTimeImmutable($moment, new DateTimeZone('UTC'));

            if ($zoneA->getOffset($utc) !== $zoneB->getOffset($utc)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Reads a wall-clock time in one zone and returns it in another; unknown zones leave it unchanged.
     */
    public static function convert(string $wallClock, ?string $from, ?string $to): DateTimeImmutable
    {
        $fromZone = self::zone($from);
        $toZone = self::zone($to);

        if ($fromZone === null || $toZone === null) {
            return new DateTimeImmutable($wallClock);
        }

        return (new DateTimeImmutable($wallClock, $fromZone))->setTimezone($toZone);
    }

    /**
     * "US/Eastern (UTC-05:00)", using the standard (winter) offset like .NET BaseUtcOffset.
     */
    public static function label(string $name): string
    {
        $offset = self::standardOffset($name);

        if ($offset === null) {
            return $name;
        }

        return sprintf('%s (UTC%s%02d:%02d)', $name, $offset < 0 ? '-' : '+', intdiv(abs($offset), 3600), intdiv(abs($offset) % 3600, 60));
    }

    /**
     * Distinct zones, east to west.
     *
     * @param  iterable<mixed>  $names
     *
     * @return list<string>
     */
    public static function sort(iterable $names): array
    {
        $unique = [];

        foreach ($names as $name) {
            $name = is_string($name) ? trim($name) : '';

            if ($name !== '') {
                $unique[strtolower($name)] ??= $name;
            }
        }

        $zones = array_values($unique);
        usort($zones, static fn(string $a, string $b): int => [self::standardOffset($b) ?? PHP_INT_MIN, $a] <=> [self::standardOffset($a) ?? PHP_INT_MIN, $b]);

        return $zones;
    }

    private static function standardOffset(string $name): ?int
    {
        $zone = self::zone($name);

        if ($zone === null) {
            return null;
        }

        $january = $zone->getOffset(new DateTimeImmutable('2026-01-15 12:00', new DateTimeZone('UTC')));
        $july = $zone->getOffset(new DateTimeImmutable('2026-07-15 12:00', new DateTimeZone('UTC')));

        return min($january, $july);
    }
}
