<?php

declare(strict_types=1);

namespace App\Application\Actions\MultisiteClients;

use App\Application\Contracts\SiteAccountDirectory;
use App\Application\DTOs\ClientAccessSummary;
use App\Application\DTOs\ClientAccount;
use App\Domain\Users\SiteAccount;
use App\Domain\Users\SiteAccountList;
use App\Exceptions\SiteDirectoryUnavailableException;
use App\Models\Site;
use App\Models\User;

/**
 * Resolves a client's stored site/account pairs and call types into names (multi-site and
 * single-site clients). Falls back to the raw values when the site databases cannot be reached.
 * Call type titles are only looked up for accounts that have selected call types, since a
 * client can have well over a thousand accounts.
 */
final readonly class DescribeClientAccess
{
    public function __construct(
        private SiteAccountDirectory $directory,
        private ListCallTypes $listCallTypes,
    ) {}

    public function handle(User $user): ClientAccessSummary
    {
        $siteAccounts = $user->clientSiteAccounts();
        $sites = Site::query()
            ->whereKey($siteAccounts->siteIds())
            ->get(['id', 'siteNum', 'siteName', 'savccReplicationDatabase'])
            ->keyBy('id');

        $available = true;
        $names = [];

        try {
            foreach ($sites as $site) {
                $names[$site->id] = array_column(
                    array_map(static fn(ClientAccount $a): array => ['number' => $a->number, 'name' => $a->name], $this->directory->accounts($site)),
                    'name',
                    'number',
                );
            }

            $withCallTypes = $user->callTypeSelection()->accountNumbers();
            $labels = $withCallTypes === [] ? [] : array_column($this->listCallTypes->handle(new SiteAccountList(array_values(array_filter(
                $siteAccounts->pairs(),
                static fn(SiteAccount $pair): bool => in_array($pair->accountNumber, $withCallTypes, true),
            )))), 'label', 'value');
        } catch (SiteDirectoryUnavailableException) {
            $available = false;
            $labels = [];
        }

        $pairs = [];

        foreach ($siteAccounts->pairs() as $pair) {
            $site = $sites->get($pair->siteId);
            $pairs[] = [
                'siteId' => $pair->siteId,
                'siteLabel' => $site instanceof Site ? $site->label() : "Site #{$pair->siteId}",
                'account' => $pair->accountNumber,
                'accountName' => $names[$pair->siteId][$pair->accountNumber] ?? null,
            ];
        }

        $callTypes = array_map(
            static fn(string $value): array => ['value' => $value, 'label' => $labels[$value] ?? $value],
            $user->callTypeSelection()->values(),
        );

        return new ClientAccessSummary($pairs, $callTypes, $available);
    }
}
