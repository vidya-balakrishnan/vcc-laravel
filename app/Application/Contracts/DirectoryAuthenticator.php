<?php

declare(strict_types=1);

namespace App\Application\Contracts;

/**
 * Verifies credentials against the corporate directory (Active Directory).
 */
interface DirectoryAuthenticator
{
    /**
     * @throws \App\Exceptions\DirectoryUnavailableException when the directory cannot be asked
     *
     * @return bool false when the directory rejects the credentials
     */
    public function authenticate(string $username, #[\SensitiveParameter] string $password): bool;
}
