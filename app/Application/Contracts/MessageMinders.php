<?php

declare(strict_types=1);

namespace App\Application\Contracts;

use App\Application\DTOs\Minders\MessageMinder;
use App\Application\DTOs\Minders\MessageMinderData;
use App\Application\DTOs\Minders\MinderAccount;
use App\Application\DTOs\Minders\MinderDid;
use App\Application\DTOs\Minders\MinderOption;
use App\Exceptions\SiteDirectoryUnavailableException;
use App\Models\Site;

/**
 * Message minders and the OpenAnswer data they refer to, on a site's OpenAnswer server.
 *
 * @throws SiteDirectoryUnavailableException from every method when that server can't be used
 */
interface MessageMinders
{
    /**
     * @return list<MinderAccount>
     */
    public function accounts(Site $site): array;

    /**
     * @return list<MinderDid>
     */
    public function dids(Site $site, int $accountId): array;

    public function did(Site $site, int $didId): ?MinderDid;

    /**
     * @return list<MinderOption>
     */
    public function callTypes(Site $site, int $didId): array;

    /**
     * @return list<MinderOption>
     */
    public function contacts(Site $site, int $didId): array;

    /**
     * @return list<MessageMinder>
     */
    public function forDid(Site $site, int $didId): array;

    public function find(Site $site, int $id): ?MessageMinder;

    public function exists(Site $site, MinderDid $did, MessageMinderData $data, ?int $exceptId = null): bool;

    public function create(Site $site, MinderDid $did, MessageMinderData $data): int;

    public function update(Site $site, int $id, MessageMinderData $data): void;

    public function delete(Site $site, int $id): void;
}
