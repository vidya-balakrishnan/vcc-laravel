<?php

declare(strict_types=1);

namespace App\Application\Actions\Calls;

use App\Application\Contracts\CallLog;
use App\Application\DTOs\Calls\CallScope;

/**
 * A call id is usable only when the call exists at the current site and belongs to one of
 * the account's accounts. .NET accepted any id (and any database name) from the browser.
 */
final readonly class CanSeeCall
{
    public function __construct(private CallLog $calls) {}

    public function handle(CallScope $scope, string $callId): bool
    {
        return preg_match('/^[\w.\-]{1,150}$/', $callId) === 1
            && $scope->allows($this->calls->accountOf($scope->site, $callId));
    }
}
