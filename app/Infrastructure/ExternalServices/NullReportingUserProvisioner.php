<?php

declare(strict_types=1);

namespace App\Infrastructure\ExternalServices;

use App\Application\Contracts\ReportingUserProvisioner;
use Psr\Log\LoggerInterface;

/**
 * Used when Pentaho sync is disabled (local review): records intent in the log only.
 */
final readonly class NullReportingUserProvisioner implements ReportingUserProvisioner
{
    public function __construct(private LoggerInterface $logger) {}

    public function provision(string $username, #[\SensitiveParameter] ?string $password, array $roles): void
    {
        $this->logger->info('Pentaho sync disabled: would provision {username} with {count} roles.', ['username' => $username, 'count' => count($roles)]);
    }

    public function updatePassword(string $username, #[\SensitiveParameter] string $password): void
    {
        $this->logger->info('Pentaho sync disabled: would update the password of {username}.', ['username' => $username]);
    }

    public function remove(string $username): void
    {
        $this->logger->info('Pentaho sync disabled: would remove {username}.', ['username' => $username]);
    }

    public function availableRoles(): array
    {
        return [];
    }
}
