<?php

declare(strict_types=1);

namespace App\Application\Actions\ClientUsers;

use App\Application\Actions\Users\ResolvePassword;
use App\Application\Contracts\ReportingUserProvisioner;
use App\Application\DTOs\ClientUserData;
use App\Domain\Users\UserType;
use App\Models\User;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Database\ConnectionInterface;

/**
 * Adds a client at one site and its reporting user (.NET ClientUsers/Add).
 */
final readonly class CreateClientUser
{
    public function __construct(
        private ConnectionInterface $db,
        private Hasher $hasher,
        private ResolvePassword $passwords,
        private ReportingUserProvisioner $reporting,
    ) {}

    public function handle(ClientUserData $data): User
    {
        $password = $this->passwords->handle($data->account);

        $user = $this->db->transaction(fn(): User => User::query()->create([
            ...$data->account->profileColumns(),
            ...$data->accessColumns(),
            'username' => $data->account->username,
            'password' => $this->hasher->make($password),
            'type' => UserType::Client,
        ]));

        $this->reporting->provision($user->username, $password, $data->grantedReportRoles());

        return $user;
    }
}
