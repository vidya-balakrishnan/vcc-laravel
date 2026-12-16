<?php

declare(strict_types=1);

namespace App\Application\DTOs\Calls;

/**
 * One page of the call log, ready to show.
 */
final readonly class CallList
{
    /**
     * @param  list<CallRecord>  $calls  times already in $timeZone
     * @param  array<string, true>  $commented  call ids that have a comment
     * @param  array<string, true>  $scripted  call ids that have Call Scripter data
     * @param  list<string>  $timeZones
     */
    public function __construct(
        public array $calls,
        public int $total,
        public int $page,
        public int $perPage,
        public string $timeZone,
        public array $timeZones,
        public array $commented,
        public array $scripted = [],
    ) {}

    public function lastPage(): int
    {
        return max(1, (int) ceil($this->total / max(1, $this->perPage)));
    }

    public function firstItem(): int
    {
        return $this->total === 0 ? 0 : (($this->page - 1) * $this->perPage) + 1;
    }

    public function lastItem(): int
    {
        return min($this->total, $this->page * $this->perPage);
    }
}
