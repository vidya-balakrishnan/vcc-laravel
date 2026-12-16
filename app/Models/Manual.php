<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Manuals\ManualAudience;
use Database\Factories\ManualFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A downloadable manual (legacy `manuals`). The PDF lives on the `manuals` disk under fileName.
 *
 * @property int $anID
 * @property string|null $name
 * @property string|null $description
 * @property string|null $fileName
 * @property ManualAudience|null $type
 * @property int|null $category
 * @property \Carbon\CarbonImmutable|null $modified
 * @property-read ManualCategory|null $categoryRecord
 */
#[Fillable(['name', 'description', 'fileName', 'type', 'category'])]
class Manual extends Model
{
    /** @use HasFactory<ManualFactory> */
    use HasFactory;

    public const CREATED_AT = null;

    public const UPDATED_AT = 'modified';

    protected $primaryKey = 'anID';

    /**
     * @return BelongsTo<ManualCategory, $this>
     */
    public function categoryRecord(): BelongsTo
    {
        return $this->belongsTo(ManualCategory::class, 'category', 'anID');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['type' => ManualAudience::class, 'category' => 'integer', 'modified' => 'immutable_datetime'];
    }
}
