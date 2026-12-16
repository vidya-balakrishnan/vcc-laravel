<?php

declare(strict_types=1);

namespace App\Application\Actions\OnCall;

use App\Exceptions\OnCallReadOnlyException;

/**
 * On-call pages change live OpenAnswer data; changes are only allowed when ONCALL_WRITE_ENABLED is on.
 */
final class EnsureOnCallWrites
{
    /**
     * @throws OnCallReadOnlyException
     */
    public function handle(): void
    {
        if (! config()->boolean('vcc.on_call.write_enabled', false)) {
            throw new OnCallReadOnlyException();
        }
    }
}
