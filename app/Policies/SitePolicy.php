<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Users\SystemPermission;
use App\Models\Site;
use App\Models\User;

/**
 * Manage Sites: System Admins holding the "Edit Sites" permission (.NET users.sites).
 */
final class SitePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isSystemAdmin() && $actor->hasPermission(SystemPermission::EditSites);
    }

    public function view(User $actor, Site $site): bool
    {
        return $this->viewAny($actor);
    }

    public function create(User $actor): bool
    {
        return $this->viewAny($actor);
    }

    public function update(User $actor, Site $site): bool
    {
        return $this->viewAny($actor);
    }

    public function delete(User $actor, Site $site): bool
    {
        return $this->viewAny($actor);
    }
}
