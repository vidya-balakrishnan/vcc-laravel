<?php

declare(strict_types=1);

namespace App\Application\Contracts;

use App\Application\DTOs\Calls\CallLogPage;
use App\Application\DTOs\Calls\CallSearch;
use App\Application\DTOs\Calls\CallSegment;
use App\Application\DTOs\Calls\ChildCall;
use App\Application\DTOs\ClientAccount;
use App\Exceptions\CallLogUnavailableException;
use App\Models\Site;

/**
 * Calls recorded in a site's replicated call-center databases (call_data, Motion, OpenAnswer).
 *
 * @throws CallLogUnavailableException from every method when the replication server can't be read
 */
interface CallLog
{
    public function search(CallSearch $search): CallLogPage;

    /**
     * @return list<ChildCall>
     */
    public function children(Site $site, string $callId): array;

    /**
     * @return list<CallSegment>
     */
    public function segments(Site $site, string $callId): array;

    /**
     * Account number that owns a call (a transferred leg belongs to its parent's account).
     */
    public function accountOf(Site $site, string $callId): ?string;

    /**
     * Recording file of a call, e.g. "/var/spool/asterisk/monitor/123.wav".
     */
    public function recordingPath(Site $site, string $callId): ?string;

    /**
     * An OpenAnswer account by its id (used for the .NET "Eastern account" rule).
     */
    public function openAnswerAccount(Site $site, int $accountId): ?ClientAccount;
}
