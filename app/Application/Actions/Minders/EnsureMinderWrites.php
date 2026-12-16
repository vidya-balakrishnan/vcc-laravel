<?php

declare(strict_types=1);

namespace App\Application\Actions\Minders;

use App\Exceptions\MindersReadOnlyException;

/**
 * Minders change live data; changes are only allowed when MINDERS_WRITE_ENABLED is on.
 */
final class EnsureMinderWrites
{
    /**
     * @throws MindersReadOnlyException
     */
    public function handle(): void
    {
        if (! config()->boolean('vcc.minders.write_enabled', false)) {
            throw new MindersReadOnlyException();
        }
    }
}
