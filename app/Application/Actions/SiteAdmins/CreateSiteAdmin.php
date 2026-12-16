<?php

declare(strict_types=1);

namespace App\Application\Actions\SiteAdmins;

use App\Application\Actions\Users\ResolvePassword;
use App\Application\Actions\Users\ResolveReportingRoles;
use App\Application\Contracts\ReportingUserProvisioner;
use App\Application\DTOs\SiteAdminData;
use App\Domain\Users\UserType;
use App\Models\User;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Database\ConnectionInterface;

final readonly class CreateSiteAdmin
{
    public function __construct(
        private ConnectionInterface $db,
        private Hasher $hasher,
        private ResolvePassword $passwords,
        private ResolveReportingRoles $roles,
        private ReportingUserProvisioner $reporting,
    ) {}

    public function handle(SiteAdminData $data): User
    {
        $password = $this->passwords->handle($data->account);

        $user = $this->db->transaction(fn(): User => User::query()->create([
            ...$data->account->profileColumns(),
            'username' => $data->account->username,
            'password' => $this->hasher->make($password),
            'type' => UserType::SiteAdmin,
            'account' => '0',
            'site' => $data->siteId,
            'siteList' => (string) $data->siteId,
        ]));

        $this->reporting->provision($user->username, $password, $this->roles->handle($data->siteId));

        return $user;
    }
}
