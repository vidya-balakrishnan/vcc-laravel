<?php

declare(strict_types=1);

namespace App\Application\DTOs\Calls;

final readonly class CallLogPage
{
    /**
     * @param  list<CallRecord>  $calls
     */
    public function __construct(
        public array $calls,
        public int $total,
    ) {}
}
