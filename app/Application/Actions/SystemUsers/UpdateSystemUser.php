<?php

declare(strict_types=1);

namespace App\Application\Actions\SystemUsers;

use App\Application\Actions\Users\ResolveReportingRoles;
use App\Application\Contracts\ReportingUserProvisioner;
use App\Application\DTOs\SystemUserData;
use App\Models\User;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Database\ConnectionInterface;

/**
 * Updates a System Admin. The username is immutable, as in the .NET portal.
 */
final readonly class UpdateSystemUser
{
    public function __construct(
        private ConnectionInterface $db,
        private Hasher $hasher,
        private ReportingUserProvisioner $reporting,
        private ResolveReportingRoles $roles,
    ) {}

    public function handle(User $user, SystemUserData $data): User
    {
        $newPassword = ! $data->usesDirectory && $data->password !== null && $data->password !== ''
            ? $data->password
            : null;

        $this->db->transaction(function () use ($user, $data, $newPassword): void {
            $user->fill([
                'fname' => $data->firstName,
                'lname' => $data->lastName,
                'email' => $data->email,
                'LDAP' => $data->usesDirectory,
                ...$data->permissionColumns(),
            ]);

            if ($newPassword !== null) {
                $user->password = $this->hasher->make($newPassword);
            }

            $user->save();
        });

        $this->reporting->provision($user->username, $newPassword, $this->roles->handle());

        return $user;
    }
}
