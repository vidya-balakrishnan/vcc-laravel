<?php

declare(strict_types=1);

namespace App\Application\DTOs;

use App\Domain\Users\CallTypeSelection;
use App\Domain\Users\ClientPermission;

/**
 * A client at one site, stored as the .NET ClientUsers screens did: site and siteList are
 * the site, account is the comma-separated account numbers, multiSite is off.
 */
final readonly class ClientUserData
{
    /**
     * @param  list<string>  $accounts
     * @param  list<ClientPermission>  $permissions
     * @param  list<string>  $reportRoles
     */
    public function __construct(
        public AccountDetails $account,
        public int $siteId,
        public array $accounts,
        public array $permissions,
        public array $reportRoles,
        public CallTypeSelection $callTypes,
    ) {}

    public function grants(ClientPermission $permission): bool
    {
        return in_array($permission, $this->permissions, true);
    }

    /**
     * Every permission column plus the legacy site/account/report/call-type columns, ready to persist.
     * Report roles and call types are only kept when their permission is granted.
     *
     * @return array<string, mixed>
     */
    public function accessColumns(): array
    {
        $columns = [];

        foreach (ClientPermission::cases() as $permission) {
            $columns[$permission->value] = $this->grants($permission);
        }

        return [
            ...$columns,
            'site' => $this->siteId,
            'siteList' => (string) $this->siteId,
            'account' => implode(',', $this->accounts),
            'multiSite' => false,
            'reportList' => $this->grants(ClientPermission::Reports) && $this->reportRoles !== [] ? implode('|', $this->reportRoles) : null,
            'callTypes' => $this->grants(ClientPermission::Dispatch) ? $this->callTypes->toLegacy() : null,
        ];
    }

    /**
     * @return list<string>
     */
    public function grantedReportRoles(): array
    {
        return $this->grants(ClientPermission::Reports) ? $this->reportRoles : [];
    }
}
