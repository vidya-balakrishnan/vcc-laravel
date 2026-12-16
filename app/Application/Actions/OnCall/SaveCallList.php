<?php

declare(strict_types=1);

namespace App\Application\Actions\OnCall;

use App\Application\Contracts\OnCallDirectory;
use App\Application\DTOs\Minders\MinderDid;
use App\Application\DTOs\OnCall\CallList;
use App\Application\DTOs\OnCall\ScheduleData;
use App\Exceptions\OnCallReadOnlyException;
use App\Models\Site;

/**
 * Creates an on-call list with its first schedule, or renames a list (.NET saveList).
 */
final readonly class SaveCallList
{
    public function __construct(
        private OnCallDirectory $directory,
        private EnsureOnCallWrites $ensureWrites,
    ) {}

    /**
     * @param  ScheduleData|null  $schedule  the first schedule of a new list
     *
     * @throws OnCallReadOnlyException
     *
     * @return int the list id
     */
    public function handle(Site $site, MinderDid $did, ?CallList $list, string $title, ?ScheduleData $schedule = null): int
    {
        $this->ensureWrites->handle();

        if ($list !== null) {
            $this->directory->renameCallList($site, $list->id, $title);

            return $list->id;
        }

        return $this->directory->transaction($site, function () use ($site, $did, $title, $schedule): int {
            $id = $this->directory->createCallList($site, $did, $title);

            if ($schedule !== null) {
                $this->directory->createSchedule($site, new CallList($id, $did->account->id, $did->id, $title), $schedule);
            }

            return $id;
        });
    }
}
