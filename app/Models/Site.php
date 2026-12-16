<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Users\UserType;
use Database\Factories\SiteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A call-center site in the legacy `sites` table.
 *
 * @property int $id
 * @property string|null $siteNum
 * @property string|null $siteName
 * @property bool|null $status
 * @property bool|null $isMotion
 * @property string|null $tz
 * @property string|null $xcallyReplicationDatabase
 * @property string|null $xcallyServer
 * @property string|null $xcallyDatabase
 * @property string|null $xcallyUser
 * @property string|null $xcallyPass
 * @property string|null $xcallyURL
 * @property string|null $xcallyURL2
 * @property string|null $oaReplicationDatabase
 * @property string|null $savccReplicationDatabase
 * @property string|null $oaServer
 * @property string|null $oaDatabase
 * @property string|null $oaUser
 * @property string|null $oaPass
 * @property string|null $slaveName
 * @property int|null $site_admins_count
 * @property int|null $clients_count
 */
#[Fillable([
    'siteNum', 'siteName', 'status', 'isMotion',
    'xcallyReplicationDatabase', 'xcallyServer', 'xcallyDatabase', 'xcallyUser', 'xcallyPass', 'xcallyURL', 'xcallyURL2',
    'oaReplicationDatabase', 'oaServer', 'oaDatabase', 'oaUser', 'oaPass',
    'savccReplicationDatabase', 'slaveName',
])]
#[Hidden(['xcallyPass', 'oaPass'])]
class Site extends Model
{
    /** @use HasFactory<SiteFactory> */
    use HasFactory;

    public $timestamps = false;

    public function label(): string
    {
        return trim("{$this->siteNum} - {$this->siteName}", ' -');
    }

    /**
     * Whether the site has an OpenAnswer database; On-Call and Minders need one
     * (.NET hid them when sites.oaDatabase was empty).
     */
    public function hasOpenAnswer(): bool
    {
        return trim((string) $this->oaDatabase) !== '';
    }

    /**
     * Accounts whose current site is this one.
     *
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'site');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withUserCounts(Builder $query): void
    {
        $query->withCount([
            'users as site_admins_count' => static fn(Builder $q) => $q->where('type', UserType::SiteAdmin->value),
            'users as clients_count' => static fn(Builder $q) => $q->where('type', UserType::Client->value),
        ]);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function search(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term) . '%';
            $query->where(static fn(Builder $q) => $q->where('siteNum', 'like', $like)->orWhere('siteName', 'like', $like));
        }
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => 'boolean', 'isMotion' => 'boolean'];
    }
}
