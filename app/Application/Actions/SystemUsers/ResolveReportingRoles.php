<?php

declare(strict_types=1);

namespace App\Application\Actions\SystemUsers;

use App\Models\Site;

/**
 * Pentaho roles a System Admin receives: the default role plus one per site,
 * named "siteNum - siteName" and ordered by site name (as in the .NET portal).
 */
final readonly class ResolveReportingRoles
{
    public const string DEFAULT_ROLE = 'Answernet Default';

    /**
     * @return list<string>
     */
    public function handle(): array
    {
        $siteRoles = Site::query()
            ->orderBy('siteName')
            ->get(['id', 'siteNum', 'siteName'])
            ->map(static fn(Site $site): string => "{$site->siteNum} - {$site->siteName}")
            ->all();

        return [self::DEFAULT_ROLE, ...array_values($siteRoles)];
    }
}
