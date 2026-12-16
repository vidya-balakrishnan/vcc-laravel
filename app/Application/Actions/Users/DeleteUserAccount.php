<?php

declare(strict_types=1);

namespace App\Application\Actions\Users;

use App\Application\Contracts\ReportingUserProvisioner;
use App\Models\User;
use Illuminate\Database\ConnectionInterface;

/**
 * Hard-deletes a portal account and its reporting user, as every .NET Delete* screen did.
 */
final readonly class DeleteUserAccount
{
    public function __construct(
        private ConnectionInterface $db,
        private ReportingUserProvisioner $reporting,
    ) {}

    public function handle(User $user): void
    {
        $this->db->transaction(static fn(): ?bool => $user->delete());

        $this->reporting->remove($user->username);
    }
}
