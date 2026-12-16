<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Users\AccountKind;
use App\Domain\Users\CallTypeSelection;
use App\Domain\Users\ClientPermission;
use App\Domain\Users\SiteAccount;
use App\Domain\Users\SiteAccountList;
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
 * @property bool|null $callLogs
 * @property bool|null $segmentLog
 * @property bool|null $recordings
 * @property bool|null $reports
 * @property string|null $reportList
 * @property bool|null $onCall
 * @property bool|null $agents
 * @property bool|null $dispatch
 * @property string|null $callTypes
 * @property \Carbon\CarbonImmutable|null $modified
 * @property-read Site|null $homeSite
 */
#[Fillable([
    'username', 'password', 'fname', 'lname', 'email', 'type', 'account', 'site', 'multiSite', 'siteList',
    'LDAP', 'siteAdmins', 'sites', 'systemAdmins', 'manuals',
    'callLogs', 'segmentLog', 'recordings', 'reports', 'reportList', 'onCall', 'agents', 'dispatch', 'callTypes',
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

    public function kind(): ?AccountKind
    {
        return AccountKind::of($this->type, $this->getAttributeOrNull('multiSite') === true);
    }

    public function hasPermission(SystemPermission $permission): bool
    {
        return $this->getAttributeOrNull($permission->value) === true;
    }

    public function hasClientPermission(ClientPermission $permission): bool
    {
        return $this->getAttributeOrNull($permission->value) === true;
    }

    /**
     * The site/account pairs of a multi-site client (legacy siteList + account columns).
     */
    public function siteAccounts(): SiteAccountList
    {
        return SiteAccountList::fromLegacy($this->siteList, $this->account);
    }

    /**
     * The site/account pairs of any client: a multi-site client's pairs, or each account of a
     * single-site client at its site (their siteList holds the site once, or is empty).
     */
    public function clientSiteAccounts(): SiteAccountList
    {
        if ($this->getAttributeOrNull('multiSite') === true) {
            return $this->siteAccounts();
        }

        return new SiteAccountList(array_map(
            fn(string $account): SiteAccount => new SiteAccount((int) $this->site, $account),
            $this->site === null ? [] : $this->currentSiteAccounts(),
        ));
    }

    public function callTypeSelection(): CallTypeSelection
    {
        return CallTypeSelection::fromLegacy($this->callTypes);
    }

    /**
     * Pentaho report roles of a client (legacy reportList, "|" separated).
     *
     * @return list<string>
     */
    public function reportRoles(): array
    {
        return array_values(array_filter(array_map(trim(...), explode('|', (string) $this->reportList)), static fn(string $role): bool => $role !== ''));
    }

    /**
     * Whether the username is in VCC_RESTRICTED_MENU_USERNAMES (.NET hard-coded "jetspring"):
     * such accounts get no Reports (as admins), no Client Users and no Tools.
     */
    public function hasRestrictedMenu(): bool
    {
        $restricted = config()->array('vcc.restricted_menu_usernames', []);

        return in_array(strtolower(trim((string) $this->username)), $restricted, true);
    }

    /**
     * Admins, and clients with the Reports permission (.NET Main/_Layout); a restricted admin gets none.
     */
    public function canUseReports(): bool
    {
        return ($this->isAdmin() && ! $this->hasRestrictedMenu()) || $this->hasClientPermission(ClientPermission::Reports);
    }

    public function canUseTools(): bool
    {
        return ! $this->hasRestrictedMenu();
    }

    /**
     * Site Admins and System Admins see the call log; clients need "Call logs" (.NET Calls/Index).
     */
    public function canViewCalls(): bool
    {
        return $this->isAdmin() || $this->hasClientPermission(ClientPermission::CallLogs);
    }

    /**
     * Site Admins and System Admins (.NET "isSiteAdmin": user types 2 and 3).
     */
    public function isAdmin(): bool
    {
        return in_array($this->type, [UserType::SiteAdmin, UserType::SystemAdmin], true);
    }

    /**
     * Whether the account may work in a site (.NET Globals.canAccessSite).
     */
    public function canAccessSite(int $siteId): bool
    {
        return match (true) {
            $this->isSystemAdmin() => Site::query()->whereKey($siteId)->exists(),
            $this->getAttributeOrNull('multiSite') === true => in_array($siteId, $this->siteAccounts()->siteIds(), true),
            default => $this->site === $siteId,
        };
    }

    /**
     * Sites the account can switch between, by site number.
     *
     * @return Builder<Site>
     */
    public function accessibleSites(): Builder
    {
        $query = Site::query()->orderBy('siteNum');

        return match (true) {
            $this->isSystemAdmin() => $query,
            $this->getAttributeOrNull('multiSite') === true => $query->whereKey($this->siteAccounts()->siteIds()),
            default => $query->whereKey($this->site ?? 0),
        };
    }

    /**
     * Client accounts at the current site (.NET Globals.currentSiteAccounts).
     *
     * @return list<string>
     */
    public function currentSiteAccounts(): array
    {
        if ($this->getAttributeOrNull('multiSite') === true) {
            return $this->siteAccounts()->accountsAt((int) $this->site);
        }

        $accounts = array_map(trim(...), explode(',', (string) $this->account));

        return array_values(array_unique(array_filter($accounts, static fn(string $account): bool => $account !== '')));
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
     * Legacy rows hold NULL for "not granted"; columns that were not selected are treated the same way.
     */
    private function getAttributeOrNull(string $key): mixed
    {
        return array_key_exists($key, $this->getAttributes()) ? $this->getAttribute($key) : null;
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
    protected function siteAdmins(Builder $query): void
    {
        $query->where('type', UserType::SiteAdmin->value);
    }

    /**
     * Client accounts that see several site/account pairs (the .NET "Multisite Clients").
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function multisiteClients(Builder $query): void
    {
        $query->where('type', UserType::Client->value)->where('multiSite', true);
    }

    /**
     * Client accounts at a single site (the .NET "Client Users"; multiSite is 0 or NULL).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function clientUsers(Builder $query): void
    {
        $query->where('type', UserType::Client->value)
            ->where(static fn(Builder $q) => $q->whereNull('multiSite')->orWhere('multiSite', false));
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
            'callLogs' => 'boolean',
            'segmentLog' => 'boolean',
            'recordings' => 'boolean',
            'reports' => 'boolean',
            'onCall' => 'boolean',
            'agents' => 'boolean',
            'dispatch' => 'boolean',
            'modified' => 'immutable_datetime',
        ];
    }
}
