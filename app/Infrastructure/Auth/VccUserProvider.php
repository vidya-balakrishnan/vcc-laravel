<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth;

use App\Application\Contracts\DirectoryAuthenticator;
use App\Models\User;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Hashing\Hasher;

/**
 * Looks users up in the legacy `users` table by username and validates
 * LDAP-flagged accounts against Active Directory, as the .NET portal did.
 */
final class VccUserProvider extends EloquentUserProvider
{
    public function __construct(
        Hasher $hasher,
        private readonly DirectoryAuthenticator $directory,
    ) {
        parent::__construct($hasher, User::class);
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    public function retrieveByCredentials(#[\SensitiveParameter] array $credentials): ?User
    {
        $username = $credentials['username'] ?? null;

        if (! is_string($username) || trim($username) === '') {
            return null;
        }

        // The legacy column is not unique; like .NET, the oldest matching account wins.
        return User::query()->whereUsername($username)->orderBy('id')->first();
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    public function validateCredentials(Authenticatable $user, #[\SensitiveParameter] array $credentials): bool
    {
        $password = $credentials['password'] ?? null;

        if (! is_string($password) || $password === '' || ! $user instanceof User) {
            return false;
        }

        if ($user->LDAP === true) {
            return $this->directory->authenticate($user->username, $password);
        }

        return parent::validateCredentials($user, $credentials);
    }

    /**
     * LDAP users' stored password is only a cache of the directory password; never rehash it here.
     *
     * @param  array<string, mixed>  $credentials
     */
    public function rehashPasswordIfRequired(Authenticatable $user, #[\SensitiveParameter] array $credentials, bool $force = false): void
    {
        if ($user instanceof User && $user->LDAP === true) {
            return;
        }

        parent::rehashPasswordIfRequired($user, $credentials, $force);
    }
}
