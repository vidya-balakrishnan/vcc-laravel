<?php

declare(strict_types=1);

namespace App\Application\Actions\ClientUsers;

use App\Application\Actions\Users\ResolvePassword;
use App\Application\Contracts\ReportingUserProvisioner;
use App\Application\DTOs\ClientUserData;
use App\Models\User;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Database\ConnectionInterface;

/**
 * Updates a client at one site (.NET ClientUsers/Edit). The username stays as it is, as in
 * .NET; the .NET portal deleted and re-created the Pentaho user on every save, here the
 * roles are synced in place.
 */
final readonly class UpdateClientUser
{
    public function __construct(
        private ConnectionInterface $db,
        private Hasher $hasher,
        private ResolvePassword $passwords,
        private ReportingUserProvisioner $reporting,
    ) {}

    public function handle(User $user, ClientUserData $data): User
    {
        $newPassword = $this->passwords->replacement($data->account);

        $this->db->transaction(function () use ($user, $data, $newPassword): void {
            $user->fill([...$data->account->profileColumns(), ...$data->accessColumns()]);

            if ($newPassword !== null) {
                $user->password = $this->hasher->make($newPassword);
            }

            $user->save();
        });

        $this->reporting->provision($user->username, $newPassword, $data->grantedReportRoles());

        return $user;
    }
}
