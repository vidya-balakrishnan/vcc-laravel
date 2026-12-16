<?php

declare(strict_types=1);

namespace App\Application\Actions\Users;

use App\Models\Site;

/**
 * Pentaho roles of an admin: the default role plus one per site, named
 * "siteNum - siteName" and ordered by site name (as in the .NET portal).
 * System Admins get every site; a Site Admin gets only their own.
 */
final readonly class ResolveReportingRoles
{
    public const string DEFAULT_ROLE = 'Answernet Default';

    /**
     * @return list<string>
     */
    public function handle(?int $onlySiteId = null): array
    {
        $siteRoles = Site::query()
            ->when($onlySiteId !== null, static fn($query) => $query->whereKey($onlySiteId))
            ->orderBy('siteName')
            ->get(['id', 'siteNum', 'siteName'])
            ->map(static fn(Site $site): string => "{$site->siteNum} - {$site->siteName}")
            ->all();

        return [self::DEFAULT_ROLE, ...array_values($siteRoles)];
    }
}
