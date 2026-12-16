<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Minders\MinderFrequency;
use App\Domain\Minders\MinderSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A scheduled email announcement for a site (legacy vcc_minders.system_minders on the
 * central minders server). Dates are stored in UTC.
 *
 * @property int $id
 * @property int|null $site
 * @property string|null $name
 * @property string|null $email
 * @property string|null $announcement
 * @property CarbonImmutable|null $startDate
 * @property CarbonImmutable|null $endDate
 * @property CarbonImmutable|null $nextDate
 * @property int|null $minderType
 * @property int|null $repeatHours
 * @property bool|null $active
 * @property bool|null $sun
 * @property bool|null $mon
 * @property bool|null $tue
 * @property bool|null $wed
 * @property bool|null $thu
 * @property bool|null $fri
 * @property bool|null $sat
 */
#[Fillable(['site', 'name', 'email', 'announcement', 'startDate', 'endDate', 'nextDate', 'minderType', 'repeatHours', 'active', 'sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'])]
class SystemMinder extends Model
{
    public const CREATED_AT = null;

    public const UPDATED_AT = 'modified';

    protected $connection = 'minders';

    protected $table = 'system_minders';

    public function frequency(): ?MinderFrequency
    {
        return MinderFrequency::tryFrom((int) $this->minderType);
    }

    /**
     * @return list<string>
     */
    public function days(): array
    {
        return array_values(array_filter(MinderSchedule::DAYS, fn(string $day): bool => $this->getAttribute($day) === true));
    }

    protected function casts(): array
    {
        return [
            'site' => 'integer',
            'minderType' => 'integer',
            'repeatHours' => 'integer',
            'active' => 'boolean',
            'sun' => 'boolean', 'mon' => 'boolean', 'tue' => 'boolean', 'wed' => 'boolean',
            'thu' => 'boolean', 'fri' => 'boolean', 'sat' => 'boolean',
            'startDate' => 'immutable_datetime',
            'endDate' => 'immutable_datetime',
            'nextDate' => 'immutable_datetime',
        ];
    }
}
