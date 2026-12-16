<?php

declare(strict_types=1);

namespace App\Application\DTOs\OnCall;

use App\Application\DTOs\Minders\MinderAccount;
use App\Application\DTOs\Minders\MinderDid;
use App\Models\Site;

/**
 * The site and OpenAnswer accounts a user may manage on-call data for.
 */
final readonly class OnCallScope
{
    /**
     * @param  list<MinderAccount>  $accounts
     */
    public function __construct(
        public Site $site,
        public array $accounts,
    ) {}

    public function allows(int $accountId): bool
    {
        return $this->account($accountId) !== null;
    }

    public function allowsDid(?MinderDid $did): bool
    {
        return $did !== null && $this->allows($did->account->id);
    }

    public function account(int $accountId): ?MinderAccount
    {
        foreach ($this->accounts as $account) {
            if ($account->id === $accountId) {
                return $account;
            }
        }

        return null;
    }
}
