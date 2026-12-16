<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A note on a call (legacy `call_comments`, one per call per site). Times are stored in UTC.
 *
 * @property int $id
 * @property string $vcc_unique_id
 * @property string $comment
 * @property int $site
 * @property string $updated_by
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $created_at
 */
#[Fillable(['vcc_unique_id', 'comment', 'site', 'updated_by'])]
class CallComment extends Model
{
    protected $table = 'call_comments';

    protected function casts(): array
    {
        return [
            'site' => 'integer',
            'updated_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }
}
