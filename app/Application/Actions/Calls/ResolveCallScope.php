<?php

declare(strict_types=1);

namespace App\Application\Actions\Calls;

use App\Application\DTOs\Calls\CallScope;
use App\Domain\Users\ClientPermission;
use App\Domain\Users\UserType;
use App\Models\Site;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Site Admins and System Admins see every call at their current site; clients need
 * "Call logs" and only see their own accounts there (.NET CallsController.Index).
 */
final class ResolveCallScope
{
    /**
     * @throws AuthorizationException
     */
    public function handle(User $user): CallScope
    {
        $admin = in_array($user->type, [UserType::SiteAdmin, UserType::SystemAdmin], true);

        if (! $user->canViewCalls()) {
            throw new AuthorizationException('Your account does not include call logs.');
        }

        $site = $user->site === null ? null : Site::query()->find($user->site);

        if (! $site instanceof Site || ! $user->canAccessSite($site->id)) {
            throw new AuthorizationException('Your account has no site.');
        }

        return new CallScope(
            site: $site,
            accounts: $admin ? null : $user->currentSiteAccounts(),
            username: $user->username,
            showAgents: $admin || $user->hasClientPermission(ClientPermission::Agents),
            playRecordings: $admin || $user->hasClientPermission(ClientPermission::Recordings),
            viewSegments: $admin || $user->hasClientPermission(ClientPermission::SegmentLog),
        );
    }
}
