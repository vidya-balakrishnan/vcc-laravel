<?php

declare(strict_types=1);

namespace App\Domain\Users;

/**
 * One client account number at one call-center site.
 */
final readonly class SiteAccount
{
    public function __construct(
        public int $siteId,
        public string $accountNumber,
    ) {}

    public function key(): string
    {
        return "{$this->siteId}:{$this->accountNumber}";
    }
}
