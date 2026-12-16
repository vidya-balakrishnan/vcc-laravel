<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Contracts\SiteAccountDirectory;
use App\Application\DTOs\ClientAccount;
use App\Application\DTOs\ClientCallType;
use App\Exceptions\SiteDirectoryUnavailableException;
use App\Models\Site;

/**
 * In-memory replacement for the replication accountList() procedure and the per-site OA databases.
 */
final class FakeSiteAccounts implements SiteAccountDirectory
{
    /** @var array<int, list<ClientAccount>> */
    private array $accounts = [];

    /** @var array<string, list<ClientCallType>> */
    private array $callTypes = [];

    private bool $available = true;

    public int $lookups = 0;

    public function withAccount(Site $site, string $number, string $name): self
    {
        $this->accounts[$site->id][] = new ClientAccount($number, $name);

        return $this;
    }

    public function withCallType(Site $site, string $account, int $id, string $title): self
    {
        $this->callTypes["{$site->id}:{$account}"][] = new ClientCallType($id, $title);

        return $this;
    }

    public function unavailable(): self
    {
        $this->available = false;

        return $this;
    }

    public function accounts(Site $site): array
    {
        $this->lookups++;
        $this->guard();

        return $this->accounts[$site->id] ?? [];
    }

    public function callTypes(Site $site, string $accountNumber): array
    {
        $this->guard();

        return $this->callTypes["{$site->id}:{$accountNumber}"] ?? [];
    }

    private function guard(): void
    {
        if (! $this->available) {
            throw new SiteDirectoryUnavailableException('Replication server unreachable (fake).');
        }
    }
}
