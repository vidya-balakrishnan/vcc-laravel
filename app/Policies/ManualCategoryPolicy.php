<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Users\SystemPermission;
use App\Models\ManualCategory;
use App\Models\User;

final class ManualCategoryPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isSystemAdmin() && $actor->hasPermission(SystemPermission::ManageManuals);
    }

    public function create(User $actor): bool
    {
        return $this->viewAny($actor);
    }

    public function update(User $actor, ManualCategory $category): bool
    {
        return $this->viewAny($actor);
    }

    public function delete(User $actor, ManualCategory $category): bool
    {
        return $this->viewAny($actor);
    }
}
