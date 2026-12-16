<?php

declare(strict_types=1);

namespace App\Application\Actions\SiteAdmins;

use App\Application\Actions\Users\ResolvePassword;
use App\Application\Actions\Users\ResolveReportingRoles;
use App\Application\Contracts\ReportingUserProvisioner;
use App\Application\DTOs\SiteAdminData;
use App\Models\User;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Database\ConnectionInterface;

/**
 * Updates a Site Admin. Unlike .NET, the reporting roles follow a site change
 * (the old site's role used to remain) and siteList stays in step with the site.
 */
final readonly class UpdateSiteAdmin
{
    public function __construct(
        private ConnectionInterface $db,
        private Hasher $hasher,
        private ResolvePassword $passwords,
        private ResolveReportingRoles $roles,
        private ReportingUserProvisioner $reporting,
    ) {}

    public function handle(User $user, SiteAdminData $data): User
    {
        $newPassword = $this->passwords->replacement($data->account);

        $this->db->transaction(function () use ($user, $data, $newPassword): void {
            // Only a single-site siteList is kept in step; legacy multi-entry lists are left alone.
            if (in_array((string) $user->siteList, ['', (string) $user->site], true)) {
                $user->siteList = (string) $data->siteId;
            }

            $user->fill([...$data->account->profileColumns(), 'site' => $data->siteId]);

            if ($newPassword !== null) {
                $user->password = $this->hasher->make($newPassword);
            }

            $user->save();
        });

        $this->reporting->provision($user->username, $newPassword, $this->roles->handle($data->siteId));

        return $user;
    }
}
