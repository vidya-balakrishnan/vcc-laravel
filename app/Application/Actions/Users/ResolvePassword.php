<?php

declare(strict_types=1);

namespace App\Application\Actions\Users;

use App\Application\DTOs\AccountDetails;
use Illuminate\Support\Str;

/**
 * The plain password an account should get, shared by every create/update action.
 */
final readonly class ResolvePassword
{
    /**
     * For a new account. Directory accounts sign in through Active Directory, so they get a
     * random placeholder (the .NET portal used the fixed, guessable "answernet").
     */
    public function handle(AccountDetails $account): string
    {
        return $account->usesDirectory ? Str::password(32) : (string) $account->password;
    }

    /**
     * For an existing account: the new password, or null to keep the current one.
     */
    public function replacement(AccountDetails $account): ?string
    {
        return ! $account->usesDirectory && $account->password !== null && $account->password !== ''
            ? $account->password
            : null;
    }
}
