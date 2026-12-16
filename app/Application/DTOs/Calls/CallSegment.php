<?php

declare(strict_types=1);

namespace App\Application\DTOs\Calls;

use DateTimeImmutable;

/**
 * A row of a call's segment log (.NET getSegmentLogs_Result).
 */
final readonly class CallSegment
{
    public function __construct(
        public string $agent,
        public string $relatedId,
        public ?string $recordingId,
        public DateTimeImmutable $start,
        public DateTimeImmutable $end,
        public string $type,
        public int $playFromSecond,
    ) {}
}
