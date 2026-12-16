<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Contracts\ReportingUserProvisioner;

/**
 * Records calls instead of talking to Pentaho.
 */
final class FakeReportingProvisioner implements ReportingUserProvisioner
{
    /** @var list<array{0: string, 1: string, 2?: list<string>}> */
    public array $calls = [];

    /** @var list<string> */
    public array $roles = ['Answernet Default', 'PUB - Service Level', 'PUB - Export Messages', 'Internal Only'];

    /** @var array<string, string|null> username => last password sent to provision() */
    public array $provisionedPasswords = [];

    public function provision(string $username, #[\SensitiveParameter] ?string $password, array $roles): void
    {
        $this->calls[] = ['provision', $username, $roles];
        $this->provisionedPasswords[$username] = $password;
    }

    public function updatePassword(string $username, #[\SensitiveParameter] string $password): void
    {
        $this->calls[] = ['updatePassword', $username];
    }

    public function remove(string $username): void
    {
        $this->calls[] = ['remove', $username];
    }

    /**
     * @return list<string>
     */
    public function rolesFor(string $username): array
    {
        foreach (array_reverse($this->calls) as $call) {
            if ($call[0] === 'provision' && $call[1] === $username) {
                return $call[2] ?? [];
            }
        }

        return [];
    }

    /**
     * @return list<string>
     */
    public function callsFor(string $method): array
    {
        return array_values(array_map(
            static fn(array $call): string => $call[1],
            array_filter($this->calls, static fn(array $call): bool => $call[0] === $method),
        ));
    }

    public function availableRoles(): array
    {
        return $this->roles;
    }
}
