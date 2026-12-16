<?php

declare(strict_types=1);

namespace App\Application\DTOs\OnCall;

/**
 * An on-call list of a DID (ccact_call_lists) with its schedules.
 */
final readonly class CallList
{
    /**
     * @param  list<Schedule>  $schedules
     */
    public function __construct(
        public int $id,
        public int $accountId,
        public int $didId,
        public string $title,
        public array $schedules = [],
    ) {}
}
