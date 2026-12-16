<?php

declare(strict_types=1);

namespace App\Application\Actions\Minders;

use App\Application\DTOs\Minders\SystemMinderData;
use App\Domain\Calls\CallTimeZones;
use App\Domain\Minders\MinderFrequency;
use App\Domain\Minders\MinderSchedule;
use App\Exceptions\MindersReadOnlyException;
use App\Models\Site;
use App\Models\SystemMinder;
use Carbon\CarbonImmutable;
use DateTimeZone;

/**
 * Creates or updates a system minder (.NET MindersController.saveSysMinder).
 *
 * As in .NET the name is fixed once created, and the next run is recalculated on
 * create and whenever an active minder is saved.
 */
final readonly class SaveSystemMinder
{
    public function __construct(private EnsureMinderWrites $ensureWrites) {}

    /**
     * @throws MindersReadOnlyException
     */
    public function handle(Site $site, SystemMinderData $data, ?SystemMinder $minder = null): SystemMinder
    {
        $this->ensureWrites->handle();

        $minder ??= new SystemMinder(['site' => $site->id, 'name' => $data->name]);
        $hourly = $data->frequency === MinderFrequency::Hourly;

        $minder->fill([
            'email' => implode(',', $data->emails),
            'announcement' => $data->announcement,
            'startDate' => $data->start,
            'endDate' => $data->end,
            'minderType' => $data->frequency->value,
            'repeatHours' => $hourly ? $data->repeatHours : 0,
            'active' => $data->active,
            ...array_combine(MinderSchedule::DAYS, array_map(static fn(string $day): bool => in_array($day, $data->days, true), MinderSchedule::DAYS)),
        ]);

        if (! $minder->exists || $data->active) {
            $minder->nextDate = CarbonImmutable::instance(MinderSchedule::nextRun(
                frequency: $data->frequency,
                start: $data->start,
                repeatHours: $hourly ? $data->repeatHours : 0,
                days: $data->days,
                zone: self::zone($site),
                now: CarbonImmutable::now('UTC'),
            ));
        }

        $minder->save();

        return $minder;
    }

    /**
     * The site's zone; .NET fell back to Eastern for zones it did not know.
     */
    public static function zone(Site $site): DateTimeZone
    {
        return CallTimeZones::zone((string) $site->tz) ?? new DateTimeZone('America/New_York');
    }
}
