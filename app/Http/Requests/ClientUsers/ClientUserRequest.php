<?php

declare(strict_types=1);

namespace App\Http\Requests\ClientUsers;

use App\Application\DTOs\ClientUserData;
use App\Domain\Users\AccountKind;
use App\Http\Requests\Users\ClientAccessRequest;
use App\Models\User;
use Illuminate\Validation\Rule;

/**
 * Create and edit form of a client at the admin's current site (.NET ClientUsers/Add and Edit).
 * Every account must be at that site; up to 2,000 accounts (one production client has 1,308).
 */
final class ClientUserRequest extends ClientAccessRequest
{
    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [...parent::messages(), 'pairs.*.site.in' => 'Accounts must be at your current site.'];
    }

    public function toData(): ClientUserData
    {
        return new ClientUserData(
            account: $this->accountDetails(),
            siteId: $this->siteId(),
            accounts: $this->siteAccounts()->accountNumbers(),
            permissions: $this->permissions(),
            reportRoles: $this->reportRoles(),
            callTypes: $this->callTypes(),
        );
    }

    protected function kind(): AccountKind
    {
        return AccountKind::Client;
    }

    protected function routeParameter(): string
    {
        return 'clientUser';
    }

    /** Clients get portal passwords; the few existing network (LDAP) clients keep signing in that way. */
    protected function allowsDirectorySignIn(): bool
    {
        return $this->target()?->LDAP === true;
    }

    protected function siteRules(): array
    {
        return ['required', 'integer', Rule::in([$this->siteId()])];
    }

    protected function maxPairs(): int
    {
        return 2000;
    }

    private function siteId(): int
    {
        $user = $this->user();

        return $user instanceof User ? (int) $user->site : 0;
    }
}
