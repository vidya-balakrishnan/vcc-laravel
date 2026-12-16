<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Manuals\ManualAudience;
use App\Domain\Users\SystemPermission;
use App\Models\Manual;
use App\Models\User;

/**
 * Manage Manuals: System Admins with the "Manage Manuals" permission.
 * Opening a manual follows the .NET ViewDoc audience rules; managers can preview any manual.
 */
final class ManualPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isSystemAdmin() && $actor->hasPermission(SystemPermission::ManageManuals);
    }

    public function create(User $actor): bool
    {
        return $this->viewAny($actor);
    }

    public function update(User $actor, Manual $manual): bool
    {
        return $this->viewAny($actor);
    }

    public function delete(User $actor, Manual $manual): bool
    {
        return $this->viewAny($actor);
    }

    public function open(User $actor, Manual $manual): bool
    {
        if ($this->viewAny($actor)) {
            return true;
        }

        return $manual->type !== null && in_array($manual->type, ManualAudience::visibleTo($actor->type), true);
    }
}
