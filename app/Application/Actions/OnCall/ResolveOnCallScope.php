<?php

declare(strict_types=1);

namespace App\Application\Actions\OnCall;

use App\Application\Contracts\OnCallDirectory;
use App\Application\DTOs\OnCall\OnCallScope;
use App\Domain\Users\ClientPermission;
use App\Exceptions\SiteDirectoryUnavailableException;
use App\Models\Site;
use App\Models\User;

/**
 * Who may manage on-call data, and for which accounts (.NET OnCall/Index): admins for every
 * account of their current site; clients with the "On call" permission for their own
 * accounts at that site. .NET's later requests accepted any account or DID; every page here
 * checks the DID against this scope.
 */
final readonly class ResolveOnCallScope
{
    public function __construct(private OnCallDirectory $directory) {}

    /**
     * @throws SiteDirectoryUnavailableException
     *
     * @return OnCallScope|null null when the user may not use On-Call
     */
    public function handle(User $user): ?OnCallScope
    {
        $isAdmin = $user->isAdmin();

        if (! $isAdmin && ! $user->hasClientPermission(ClientPermission::OnCall)) {
            return null;
        }

        $site = Site::query()->find($user->site);

        if (! $site instanceof Site) {
            return null;
        }

        return new OnCallScope($site, $this->directory->accounts($site, $isAdmin ? null : $user->currentSiteAccounts()));
    }

    /**
     * Whether the user may open On-Call at all, without contacting OpenAnswer (for the menu).
     */
    public static function allows(User $user): bool
    {
        return $user->isAdmin() || $user->hasClientPermission(ClientPermission::OnCall);
    }
}
