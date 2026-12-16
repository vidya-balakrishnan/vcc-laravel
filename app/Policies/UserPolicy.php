<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Users\SystemPermission;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * System User management (the .NET "System Admins" screens).
 *
 * Only System Admins holding the "System Admins" permission may manage other
 * System Admins. The root account (id 1) and non-admin accounts are treated as
 * not found, as the .NET portal hid them from this module.
 */
final class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isSystemAdmin() && $actor->hasPermission(SystemPermission::ManageSystemAdmins);
    }

    public function view(User $actor, User $target): Response
    {
        if (! $target->isSystemAdmin() || $target->isRoot()) {
            return Response::denyAsNotFound();
        }

        return $this->viewAny($actor) ? Response::allow() : Response::deny();
    }

    public function create(User $actor): bool
    {
        return $this->viewAny($actor);
    }

    public function update(User $actor, User $target): Response
    {
        return $this->view($actor, $target);
    }

    public function delete(User $actor, User $target): Response
    {
        $response = $this->view($actor, $target);

        if ($response->allowed() && $actor->is($target)) {
            return Response::deny('You cannot delete your own account.');
        }

        return $response;
    }
}
