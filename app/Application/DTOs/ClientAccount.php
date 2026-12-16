<?php

declare(strict_types=1);

namespace App\Application\DTOs;

/**
 * A client account at a site (account_num / account_name from the site's phone_did data).
 */
final readonly class ClientAccount
{
    public function __construct(
        public string $number,
        public string $name,
    ) {}

    public function label(): string
    {
        return $this->name === '' ? $this->number : "{$this->number} - {$this->name}";
    }
}
