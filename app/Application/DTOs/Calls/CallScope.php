<?php

declare(strict_types=1);

namespace App\Application\DTOs\Calls;

use App\Models\Site;

/**
 * What the signed-in account may see on the Calls page at its current site
 * (.NET isSiteAdmin / callLogs / agents / recordings / segmentLog checks).
 */
final readonly class CallScope
{
    /**
     * @param  list<string>|null  $accounts  null = every account at the site (Site and System Admins)
     */
    public function __construct(
        public Site $site,
        public ?array $accounts,
        public string $username,
        public bool $showAgents,
        public bool $playRecordings,
        public bool $viewSegments,
    ) {}

    public function isAdmin(): bool
    {
        return $this->accounts === null;
    }

    public function allows(?string $account): bool
    {
        return $account !== null && ($this->accounts === null || in_array($account, $this->accounts, true));
    }
}
