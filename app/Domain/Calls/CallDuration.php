<?php

declare(strict_types=1);

namespace App\Domain\Calls;

/**
 * Duration formats used on the Calls page.
 */
final class CallDuration
{
    /**
     * Call length as hh:mm:ss (.NET TimeSpan).
     */
    public static function clock(int $seconds): string
    {
        $seconds = max(0, $seconds);

        return sprintf('%02d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
    }

    /**
     * Talk time from call_data: mm:ss, or hh:mm:ss from one hour (.NET savccEntities.FormatTalkTime).
     */
    public static function talk(mixed $raw): string
    {
        if (! is_scalar($raw) || trim((string) $raw) === '') {
            return '';
        }

        $raw = trim((string) $raw);

        if (! is_numeric($raw)) {
            return $raw;
        }

        $seconds = (int) floor((float) $raw);

        if ($seconds < 0) {
            return '';
        }

        return $seconds >= 3600
            ? self::clock($seconds)
            : sprintf('%02d:%02d', intdiv($seconds, 60), $seconds % 60);
    }
}
