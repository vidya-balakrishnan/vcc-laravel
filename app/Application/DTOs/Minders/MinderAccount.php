<?php

declare(strict_types=1);

namespace App\Application\DTOs\Minders;

/**
 * An OpenAnswer account (ccact_accounts) at a site.
 */
final readonly class MinderAccount
{
    public function __construct(
        public int $id,
        public string $number,
        public string $name,
    ) {}

    public function label(): string
    {
        return trim("{$this->number} - {$this->name}", ' -');
    }
}
