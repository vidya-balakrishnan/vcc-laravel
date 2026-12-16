<?php

declare(strict_types=1);

namespace App\Application\Actions\OnCall;

use App\Application\Contracts\OnCallDirectory;
use App\Application\DTOs\OnCall\CallList;
use App\Application\DTOs\OnCall\Schedule;
use App\Application\DTOs\OnCall\ScheduleData;
use App\Exceptions\OnCallReadOnlyException;
use App\Models\Site;

/**
 * Adds a schedule to an on-call list or changes one (.NET saveList with a schedule).
 */
final readonly class SaveSchedule
{
    public function __construct(
        private OnCallDirectory $directory,
        private EnsureOnCallWrites $ensureWrites,
    ) {}

    /**
     * @throws OnCallReadOnlyException
     *
     * @return int the schedule id
     */
    public function handle(Site $site, CallList $list, ?Schedule $schedule, ScheduleData $data): int
    {
        $this->ensureWrites->handle();

        if ($schedule === null) {
            return $this->directory->createSchedule($site, $list, $data);
        }

        $this->directory->updateSchedule($site, $schedule->id, $data);

        return $schedule->id;
    }
}
