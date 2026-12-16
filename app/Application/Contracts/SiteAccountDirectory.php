<?php

declare(strict_types=1);

namespace App\Application\Contracts;

use App\Application\DTOs\ClientAccount;
use App\Application\DTOs\ClientCallType;
use App\Exceptions\SiteDirectoryUnavailableException;
use App\Models\Site;

/**
 * Client accounts and call types that live in each site's own databases.
 */
interface SiteAccountDirectory
{
    /**
     * @throws SiteDirectoryUnavailableException
     *
     * @return list<ClientAccount>
     */
    public function accounts(Site $site): array;

    /**
     * @throws SiteDirectoryUnavailableException
     *
     * @return list<ClientCallType>
     */
    public function callTypes(Site $site, string $accountNumber): array;
}
