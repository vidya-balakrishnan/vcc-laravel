<?php

declare(strict_types=1);

namespace App\Http\Requests\SystemUsers;

use App\Application\DTOs\SystemUserData;
use App\Domain\Users\AccountKind;
use App\Domain\Users\SystemPermission;
use App\Http\Requests\Users\AccountRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Create and edit form of a System Admin (.NET AddSystemAdmin / EditSystemAdmin).
 */
final class SystemUserRequest extends AccountRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'permissions' => ['array'],
            'permissions.*' => ['string', 'distinct', Rule::enum(SystemPermission::class)],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $editingSelf = $this->target() !== null && $this->user()?->is($this->target()) === true;

                if ($editingSelf && ! in_array(SystemPermission::ManageSystemAdmins, $this->permissions(), true)) {
                    $validator->errors()->add('permissions', 'You cannot remove your own System Admins permission.');
                }
            },
        ];
    }

    public function toData(): SystemUserData
    {
        $account = $this->accountDetails();

        return new SystemUserData(
            firstName: $account->firstName,
            lastName: $account->lastName,
            email: $account->email,
            usesDirectory: $account->usesDirectory,
            password: $account->password,
            permissions: $this->permissions(),
            username: $this->target() === null ? $account->username : null,
        );
    }

    protected function kind(): AccountKind
    {
        return AccountKind::SystemAdmin;
    }

    protected function routeParameter(): string
    {
        return 'systemUser';
    }

    /**
     * @return list<SystemPermission>
     */
    private function permissions(): array
    {
        return array_values(array_filter(array_map(
            static fn(mixed $value): ?SystemPermission => is_string($value) ? SystemPermission::tryFrom($value) : null,
            $this->array('permissions'),
        )));
    }
}
