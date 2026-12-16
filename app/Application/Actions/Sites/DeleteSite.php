<?php

declare(strict_types=1);

namespace App\Application\Actions\Sites;

use App\Domain\Users\UserType;
use App\Exceptions\SiteInUseException;
use App\Jobs\SyncReportingRoles;
use App\Models\Site;
use App\Models\User;
use Illuminate\Database\ConnectionInterface;

/**
 * Deletes a site that no client or Site Admin uses any more.
 *
 * The .NET portal silently deleted every client and Site Admin of the site
 * (and the users.site foreign key cascades); here that is refused instead.
 * System Admins on the site move to the first remaining site, as in .NET.
 */
final readonly class DeleteSite
{
    public function __construct(private ConnectionInterface $db) {}

    /**
     * @throws SiteInUseException
     */
    public function handle(Site $site): void
    {
        $inUse = $this->dependentAccounts($site);

        if ($inUse > 0) {
            throw SiteInUseException::withAccounts($inUse);
        }

        $this->db->transaction(function () use ($site): void {
            $replacement = Site::query()->whereKeyNot($site->id)->orderBy('siteNum')->value('id');

            User::query()->where('type', UserType::SystemAdmin->value)->where('site', $site->id)
                ->update(['site' => is_numeric($replacement) ? (int) $replacement : null]);

            $site->delete();
        });

        SyncReportingRoles::dispatch()->afterResponse();
    }

    private function dependentAccounts(Site $site): int
    {
        $direct = User::query()
            ->whereIn('type', [UserType::Client->value, UserType::SiteAdmin->value])
            ->where('site', $site->id)
            ->count();

        $viaSiteList = User::query()->multisiteClients()->where('site', '!=', $site->id)->get(['id', 'type', 'multiSite', 'siteList', 'account'])
            ->filter(static fn(User $user): bool => in_array($site->id, $user->siteAccounts()->siteIds(), true))
            ->count();

        return $direct + $viaSiteList;
    }
}
