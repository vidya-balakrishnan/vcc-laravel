<?php

declare(strict_types=1);

namespace App\Application\Contracts;

/**
 * Keeps portal accounts in step with the reporting server (Pentaho), as the .NET portal did.
 * Implementations must never throw: a reporting outage must not block user management.
 */
interface ReportingUserProvisioner
{
    /**
     * Ensure the account exists and holds exactly these roles. A null password leaves an
     * existing account's password untouched (a new account gets a random one).
     *
     * @param  list<string>  $roles
     */
    public function provision(string $username, #[\SensitiveParameter] ?string $password, array $roles): void;

    /**
     * Ensure the account exists and set its password.
     */
    public function updatePassword(string $username, #[\SensitiveParameter] string $password): void;

    public function remove(string $username): void;

    /**
     * Role names that exist on the reporting server (empty when unavailable).
     *
     * @return list<string>
     */
    public function availableRoles(): array;
}
