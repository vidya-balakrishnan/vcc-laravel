<?php

declare(strict_types=1);

namespace App\Application\DTOs;

final readonly class SiteAdminData
{
    public function __construct(
        public AccountDetails $account,
        public int $siteId,
    ) {}
}
