<?php

declare(strict_types=1);

namespace App\Application\Actions\MultisiteClients;

use App\Application\Actions\Users\ResolvePassword;
use App\Application\Contracts\ReportingUserProvisioner;
use App\Application\DTOs\MultisiteClientData;
use App\Domain\Users\UserType;
use App\Models\User;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Database\ConnectionInterface;

final readonly class CreateMultisiteClient
{
    public function __construct(
        private ConnectionInterface $db,
        private Hasher $hasher,
        private ResolvePassword $passwords,
        private ReportingUserProvisioner $reporting,
    ) {}

    public function handle(MultisiteClientData $data): User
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
