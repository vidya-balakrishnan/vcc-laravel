<?php

declare(strict_types=1);

namespace App\Application\Actions\MultisiteClients;

use App\Application\Contracts\SiteAccountDirectory;
use App\Domain\Users\CallTypeSelection;
use App\Domain\Users\SiteAccountList;
use App\Exceptions\SiteDirectoryUnavailableException;
use App\Models\Site;

/**
 * Every call type of the given site accounts (.NET GetMultisiteCalltypes), labelled
 * "siteNum - siteName · account · title" and valued "account:callTypeId".
 */
final readonly class ListCallTypes
{
    public function __construct(private SiteAccountDirectory $directory) {}

    /**
     * @throws SiteDirectoryUnavailableException
     *
     * @return list<array{value: string, label: string}>
     */
    public function handle(SiteAccountList $siteAccounts): array
    {
        $sites = Site::query()
            ->whereKey($siteAccounts->siteIds())
            ->get(['id', 'siteNum', 'siteName', 'oaServer', 'oaDatabase', 'oaUser', 'oaPass'])
            ->keyBy('id');

        $options = [];

        foreach ($siteAccounts->pairs() as $pair) {
            $site = $sites->get($pair->siteId);

            if (! $site instanceof Site) {
                continue;
            }

            foreach ($this->directory->callTypes($site, $pair->accountNumber) as $callType) {
                $value = CallTypeSelection::value($pair->accountNumber, $callType->id);
                $options[$value] ??= ['value' => $value, 'label' => "{$site->label()} · {$pair->accountNumber} · {$callType->title}"];
            }
        }

        return array_values($options);
    }
}
