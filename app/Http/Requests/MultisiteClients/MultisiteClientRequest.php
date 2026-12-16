<?php

declare(strict_types=1);

namespace App\Http\Requests\MultisiteClients;

use App\Application\DTOs\MultisiteClientData;
use App\Domain\Users\AccountKind;
use App\Http\Requests\Users\ClientAccessRequest;

/**
 * Create and edit form of a multi-site client (.NET AddMultisiteClientUser / EditMultisiteClientUser).
 */
final class MultisiteClientRequest extends ClientAccessRequest
{
    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [...parent::messages(), 'pairs.required' => 'Add at least one site account.'];
    }

    public function toData(): MultisiteClientData
    {
        return new MultisiteClientData(
            account: $this->accountDetails(),
            siteAccounts: $this->siteAccounts(),
            permissions: $this->permissions(),
            reportRoles: $this->reportRoles(),
            callTypes: $this->callTypes(),
        );
    }

    protected function kind(): AccountKind
    {
        return AccountKind::MultisiteClient;
    }

    protected function routeParameter(): string
    {
        return 'multisiteClient';
    }

    protected function allowsDirectorySignIn(): bool
    {
        return false;
    }
}
