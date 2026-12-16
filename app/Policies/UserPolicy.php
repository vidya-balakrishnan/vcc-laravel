<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Users\AccountKind;
use App\Domain\Users\SystemPermission;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Who may manage which kind of account (the .NET Admin screens):
 *
 * - System Admins: a System Admin with the "System Admins" permission
 * - Site Admins: a System Admin with the "Site Admins" permission
 * - Multisite Clients: any System Admin
 *
 * The root account (id 1) and accounts of another kind are treated as not found.
 * Usage: Gate::authorize('viewAny', [User::class, AccountKind::SiteAdmin]).
 */
final class UserPolicy
{
    public function viewAny(User $actor, AccountKind $kind): bool
    {
        if (! $actor->isSystemAdmin()) {
            return false;
        }

        return match ($kind) {
            AccountKind::SystemAdmin => $actor->hasPermission(SystemPermission::ManageSystemAdmins),
            AccountKind::SiteAdmin => $actor->hasPermission(SystemPermission::ManageSiteAdmins),
            AccountKind::MultisiteClient => true,
            AccountKind::Client => false,
        };
    }

    public function create(User $actor, AccountKind $kind): bool
    {
        return $this->viewAny($actor, $kind);
    }

    public function view(User $actor, User $target): Response
    {
        $kind = $target->kind();

        if ($kind === null || $kind === AccountKind::Client || $target->isRoot()) {
            return Response::denyAsNotFound();
        }

        return $this->viewAny($actor, $kind) ? Response::allow() : Response::deny();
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
