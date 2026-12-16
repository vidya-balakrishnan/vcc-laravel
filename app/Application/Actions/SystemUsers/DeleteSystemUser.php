<?php

declare(strict_types=1);

namespace App\Application\Actions\SystemUsers;

use App\Application\Contracts\ReportingUserProvisioner;
use App\Models\User;
use Illuminate\Database\ConnectionInterface;

final readonly class DeleteSystemUser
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
