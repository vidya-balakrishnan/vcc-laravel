<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Contracts\DirectoryAuthenticator;
use App\Exceptions\DirectoryUnavailableException;

/**
 * In-memory Active Directory for tests.
 */
final class FakeDirectory implements DirectoryAuthenticator
{
    /** @var array<string, string> lower-cased username => password */
    private array $accounts = [];

    /** @var list<string> */
    public array $attempts = [];

    private bool $available = true;

    public function unavailable(): self
    {
        $this->available = false;

        return $this;
    }

    public function withAccount(string $username, string $password): self
    {
        $this->accounts[mb_strtolower($username)] = $password;

        return $this;
    }

    public function authenticate(string $username, #[\SensitiveParameter] string $password): bool
    {
        $this->attempts[] = $username;

        if (! $this->available) {
            throw new DirectoryUnavailableException('Directory down (fake).');
        }

        return $password !== '' && ($this->accounts[mb_strtolower($username)] ?? null) === $password;
    }
}
