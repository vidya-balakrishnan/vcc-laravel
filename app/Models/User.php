<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Users\SystemPermission;
use App\Domain\Users\UserType;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * A portal account in the legacy `users` table (shared with the .NET portal).
 *
 * @property int $id
 * @property string $username
 * @property string|null $password
 * @property string|null $fname
 * @property string|null $lname
 * @property string|null $email
 * @property UserType|null $type
 * @property string|null $account
 * @property int|null $site
 * @property bool|null $multiSite
 * @property string|null $siteList
 * @property bool|null $LDAP
 * @property bool|null $siteAdmins
 * @property bool|null $sites
 * @property bool|null $systemAdmins
 * @property bool|null $manuals
 * @property \Carbon\CarbonImmutable|null $modified
 * @property-read Site|null $homeSite
 */
#[Fillable([
    'username', 'password', 'fname', 'lname', 'email', 'type', 'account', 'site',
    'LDAP', 'siteAdmins', 'sites', 'systemAdmins', 'manuals',
])]
#[Hidden(['password'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    /** The original administrator account; hidden from and protected in user management (as in .NET). */
    public const int ROOT_ID = 1;

    public const CREATED_AT = null;

    public const UPDATED_AT = 'modified';

    /** The legacy table has no remember_token column, so "remember me" is not offered. */
    protected $rememberTokenName = '';

    public function isSystemAdmin(): bool
    {
        return $this->type === UserType::SystemAdmin;
    }

    public function isRoot(): bool
    {
        return $this->id === self::ROOT_ID;
    }

    public function hasPermission(SystemPermission $permission): bool
    {
        // Legacy rows hold NULL for "not granted"; unloaded columns are treated the same way.
        return array_key_exists($permission->value, $this->getAttributes())
            && $this->getAttribute($permission->value) === true;
    }

    public function fullName(): string
    {
        return trim("{$this->fname} {$this->lname}");
    }

    public function initials(): string
    {
        $initials = mb_substr((string) $this->fname, 0, 1) . mb_substr((string) $this->lname, 0, 1);

        return mb_strtoupper($initials !== '' ? $initials : mb_substr($this->username, 0, 2));
    }

    /**
     * @return BelongsTo<Site, $this>
     */
    public function homeSite(): BelongsTo
    {
        return $this->belongsTo(Site::class, 'site');
    }

    /**
     * System Admin accounts that may be managed in the UI (everyone except the root account).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function manageableSystemAdmins(Builder $query): void
    {
        $query->where('type', UserType::SystemAdmin->value)->where('id', '!=', self::ROOT_ID);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function search(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term) . '%';

        $query->where(static function (Builder $query) use ($like): void {
            $query->where('fname', 'like', $like)
                ->orWhere('lname', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('username', 'like', $like);
        });
    }

    /**
     * Case- and whitespace-insensitive username lookup (the legacy column has no unique index).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function whereUsername(Builder $query, string $username): void
    {
        $query->whereRaw('LOWER(TRIM(username)) = ?', [mb_strtolower(trim($username))]);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => UserType::class,
            'site' => 'integer',
            'multiSite' => 'boolean',
            'LDAP' => 'boolean',
            'siteAdmins' => 'boolean',
            'sites' => 'boolean',
            'systemAdmins' => 'boolean',
            'manuals' => 'boolean',
            'modified' => 'immutable_datetime',
        ];
    }
}
