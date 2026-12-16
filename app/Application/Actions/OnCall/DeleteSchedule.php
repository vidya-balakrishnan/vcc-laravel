<?php

declare(strict_types=1);

namespace App\Application\Actions\OnCall;

use App\Application\Contracts\OnCallDirectory;
use App\Application\DTOs\OnCall\Schedule;
use App\Exceptions\OnCallReadOnlyException;
use App\Models\Site;

/**
 * Marks a schedule deleted (.NET deleteSchedule).
 */
final readonly class DeleteSchedule
{
    public function __construct(
        private OnCallDirectory $directory,
        private EnsureOnCallWrites $ensureWrites,
    ) {}

    /**
     * @throws OnCallReadOnlyException
     */
    public function handle(Site $site, Schedule $schedule): void
    {
        $this->ensureWrites->handle();
        $this->directory->deleteSchedule($site, $schedule->id);
    }
}
