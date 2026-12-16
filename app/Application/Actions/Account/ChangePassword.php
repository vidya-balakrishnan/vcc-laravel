<?php

declare(strict_types=1);

namespace App\Application\Actions\Account;

use App\Application\Contracts\ReportingUserProvisioner;
use App\Models\User;
use Illuminate\Contracts\Hashing\Hasher;

/**
 * Sets a portal account's own password and the matching reporting (Pentaho) password
 * (.NET ChangePass). The reporting update runs after the save and never blocks it.
 */
final readonly class ChangePassword
{
    public function __construct(
        private Hasher $hasher,
        private ReportingUserProvisioner $reporting,
    ) {}

    public function handle(User $user, #[\SensitiveParameter] string $password): void
    {
        $user->forceFill(['password' => $this->hasher->make($password)])->save();

        $this->reporting->updatePassword($user->username, $password);
    }
}
