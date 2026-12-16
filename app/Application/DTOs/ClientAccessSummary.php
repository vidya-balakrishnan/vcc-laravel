<?php

declare(strict_types=1);

namespace App\Application\DTOs;

/**
 * Human-readable view of a multi-site client's site accounts and dispatch call types.
 */
final readonly class ClientAccessSummary
{
    /**
     * @param  list<array{siteId: int, siteLabel: string, account: string, accountName: ?string}>  $pairs
     * @param  list<array{value: string, label: string}>  $callTypes
     */
    public function __construct(
        public array $pairs,
        public array $callTypes,
        public bool $directoryAvailable,
    ) {}
}
