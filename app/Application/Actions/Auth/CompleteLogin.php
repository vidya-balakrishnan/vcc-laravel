<?php

declare(strict_types=1);

namespace App\Application\Actions\Auth;

use App\Application\Contracts\ReportingUserProvisioner;
use App\Models\Site;
use App\Models\User;
use Illuminate\Contracts\Hashing\Hasher;

/**
 * Business rules the .NET portal applied after every successful login.
 */
final readonly class CompleteLogin
{
    public function __construct(
        private Hasher $hasher,
        private ReportingUserProvisioner $reporting,
    ) {}

    public function handle(User $user, #[\SensitiveParameter] string $password): void
    {
        $this->applyDefaultSite($user);
        $passwordChanged = $this->cacheDirectoryPassword($user, $password);

        if ($user->isDirty()) {
            $user->save();
        }

        if ($passwordChanged) {
            $this->reporting->updatePassword($user->username, $password);
        }
    }

    /**
     * Multi-site users land on one of their sites; System Admins always have a site.
     */
    private function applyDefaultSite(User $user): void
    {
        if ($user->multiSite === true) {
            $sites = $this->siteIds((string) $user->siteList);

            if ($sites !== [] && ! in_array($user->site, $sites, true)) {
                $user->site = $sites[0];
            }
        }

        if ($user->isSystemAdmin() && ($user->site === null || ! Site::query()->whereKey($user->site)->exists())) {
            $firstSite = Site::query()->orderBy('siteNum')->value('id');
            $user->site = is_numeric($firstSite) ? (int) $firstSite : null;
        }
    }

    /**
     * The .NET portal keeps the latest directory password in `users.password` (and Pentaho).
     */
    private function cacheDirectoryPassword(User $user, #[\SensitiveParameter] string $password): bool
    {
        if ($user->LDAP !== true || $this->hasher->check($password, (string) $user->password)) {
            return false;
        }

        $user->password = $this->hasher->make($password);

        return true;
    }

    /**
     * @return list<int>
     */
    private function siteIds(string $siteList): array
    {
        $ids = array_map(trim(...), explode(',', $siteList));

        return array_values(array_unique(array_map(intval(...), array_filter($ids, is_numeric(...)))));
    }
}
