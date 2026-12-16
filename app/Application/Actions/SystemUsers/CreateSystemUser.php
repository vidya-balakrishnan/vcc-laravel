<?php

declare(strict_types=1);

namespace App\Application\Actions\SystemUsers;

use App\Application\Actions\Users\ResolveReportingRoles;
use App\Application\Contracts\ReportingUserProvisioner;
use App\Application\DTOs\SystemUserData;
use App\Domain\Users\UserType;
use App\Models\User;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Str;

final readonly class CreateSystemUser
{
    public function __construct(
        private ConnectionInterface $db,
        private Hasher $hasher,
        private ReportingUserProvisioner $reporting,
        private ResolveReportingRoles $roles,
    ) {}

    public function handle(SystemUserData $data): User
    {
        // Directory accounts sign in through Active Directory; the stored value is a
        // random placeholder (the .NET portal used the fixed, guessable "answernet").
        $password = $data->usesDirectory ? Str::password(32) : (string) $data->password;

        $user = $this->db->transaction(fn(): User => User::query()->create([
            'username' => (string) $data->username,
            'password' => $this->hasher->make($password),
            'fname' => $data->firstName,
            'lname' => $data->lastName,
            'email' => $data->email,
            'type' => UserType::SystemAdmin,
            'account' => '0',
            'LDAP' => $data->usesDirectory,
            ...$data->permissionColumns(),
        ]));

        $this->reporting->provision($user->username, $password, $this->roles->handle());

        return $user;
    }
}
