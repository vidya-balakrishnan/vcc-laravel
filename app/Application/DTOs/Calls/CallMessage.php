<?php

declare(strict_types=1);

namespace App\Application\DTOs\Calls;

use DateTimeImmutable;

/**
 * An OpenAnswer message taken on a call (.NET Calls/ViewMessage).
 */
final readonly class CallMessage
{
    /**
     * @param  list<array{time: ?DateTimeImmutable, name: string, contact: string}>  $deliveries
     * @param  list<array{caption: string, value: string}>  $fields
     */
    public function __construct(
        public int $id,
        public string $accountNumber,
        public int $accountId,
        public ?DateTimeImmutable $takenAt,
        public string $callType,
        public array $deliveries,
        public array $fields,
    ) {}
}
