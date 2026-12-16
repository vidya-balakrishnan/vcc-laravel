<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Application\Actions\Users\ResolveReportingRoles;
use App\Application\Contracts\ReportingUserProvisioner;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Re-applies Pentaho roles after the site list changes (.NET assignSiteToAdmins):
 * every System Admin gets all sites; Site Admins of $siteId get their renamed site.
 *
 * Dispatched after the response, so a slow reporting server never delays the page.
 */
final class SyncReportingRoles implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly ?int $siteId = null) {}

    public function handle(ReportingUserProvisioner $reporting, ResolveReportingRoles $roles): void
    {
        $allSites = $roles->handle();

        User::query()->manageableSystemAdmins()->orderBy('id')->select(['id', 'username'])
            ->each(static fn(User $admin) => $reporting->provision($admin->username, null, $allSites));

        if ($this->siteId === null) {
            return;
        }

        $siteRoles = $roles->handle($this->siteId);

        User::query()->siteAdmins()->where('site', $this->siteId)->orderBy('id')->select(['id', 'username'])
            ->each(static fn(User $admin) => $reporting->provision($admin->username, null, $siteRoles));
    }
}
