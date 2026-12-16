<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ManualCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A manual category (legacy `manuals_category`). The similar `manuals_categories`
 * table is not used by the .NET portal.
 *
 * @property int $anID
 * @property string|null $catName
 * @property int|null $sort
 * @property int|null $manuals_count
 */
#[Fillable(['catName', 'sort'])]
class ManualCategory extends Model
{
    /** @use HasFactory<ManualCategoryFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $table = 'manuals_category';

    protected $primaryKey = 'anID';

    /**
     * @return HasMany<Manual, $this>
     */
    public function manuals(): HasMany
    {
        return $this->hasMany(Manual::class, 'category');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['sort' => 'integer'];
    }
}
