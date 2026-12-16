<?php

declare(strict_types=1);

namespace App\Application\DTOs;

/**
 * Identity and sign-in details common to every portal account.
 */
final readonly class AccountDetails
{
    public function __construct(
        public string $firstName,
        public string $lastName,
        public string $email,
        public bool $usesDirectory,
        #[\SensitiveParameter]
        public ?string $password,
        public string $username,
    ) {}

    /**
     * @return array{fname: string, lname: string, email: string, LDAP: bool}
     */
    public function profileColumns(): array
    {
        return ['fname' => $this->firstName, 'lname' => $this->lastName, 'email' => $this->email, 'LDAP' => $this->usesDirectory];
    }
}
