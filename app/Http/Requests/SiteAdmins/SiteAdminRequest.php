<?php

declare(strict_types=1);

namespace App\Http\Requests\SiteAdmins;

use App\Application\DTOs\SiteAdminData;
use App\Domain\Users\AccountKind;
use App\Http\Requests\Users\AccountRequest;

/**
 * Create and edit form of a Site Admin (.NET AddSiteAdmin / EditSiteAdmin).
 */
final class SiteAdminRequest extends AccountRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'site' => ['required', 'integer', 'exists:sites,id'],
        ];
    }

    public function toData(): SiteAdminData
    {
        return new SiteAdminData($this->accountDetails(), $this->integer('site'));
    }

    protected function kind(): AccountKind
    {
        return AccountKind::SiteAdmin;
    }

    protected function routeParameter(): string
    {
        return 'siteAdmin';
    }
}
