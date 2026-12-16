<?php

declare(strict_types=1);

namespace App\Application\Contracts;

use App\Application\DTOs\Calls\CallMessage;
use App\Exceptions\CallLogUnavailableException;
use App\Models\Site;

/**
 * Messages in a site's live OpenAnswer database.
 */
interface CallMessages
{
    /**
     * @throws CallLogUnavailableException
     */
    public function find(Site $site, int $messageId): ?CallMessage;
}
