<?php

declare(strict_types=1);

namespace App\Domain\Calls;

use DateTimeImmutable;

/**
 * A wall-clock range in one time zone; `to` is inclusive for filters, exclusive for typed searches.
 */
final readonly class TimeWindow
{
    public function __construct(
        public DateTimeImmutable $from,
        public DateTimeImmutable $to,
    ) {}

    public function shift(string $fromZone, string $toZone): self
    {
        return new self(
            CallTimeZones::convert($this->from->format('Y-m-d H:i:s'), $fromZone, $toZone),
            CallTimeZones::convert($this->to->format('Y-m-d H:i:s'), $fromZone, $toZone),
        );
    }
}
