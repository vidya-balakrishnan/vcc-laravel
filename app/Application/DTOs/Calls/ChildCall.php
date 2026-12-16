<?php

declare(strict_types=1);

namespace App\Application\DTOs\Calls;

use DateTimeImmutable;

/**
 * A transferred leg of a call (.NET getChildCalls_Result).
 */
final readonly class ChildCall
{
    public function __construct(
        public string $callId,
        public string $agent,
        public string $dod,
        public DateTimeImmutable $start,
        public DateTimeImmutable $end,
        public bool $hasRecording,
    ) {}
}
