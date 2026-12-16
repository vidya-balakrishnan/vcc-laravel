<?php

declare(strict_types=1);

namespace App\Http\Requests\SystemUsers;

use App\Application\DTOs\SystemUserData;
use App\Domain\Users\SystemPermission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Rules shared by the create and edit System User forms.
 */
abstract class SystemUserRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'fname' => ['required', 'string', 'max:50'],
            'lname' => ['required', 'string', 'max:50'],
            'email' => ['required', 'string', 'email', 'max:100'],
            'LDAP' => ['required', 'boolean'],
            'password' => [
                $this->passwordIsRequired() ? 'required' : 'nullable',
                'exclude_if:LDAP,1',
                'string',
                'max:128',
                'confirmed',
                Password::min(8),
            ],
            'permissions' => ['array'],
            'permissions.*' => ['string', 'distinct', Rule::enum(SystemPermission::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['fname' => 'first name', 'lname' => 'last name', 'LDAP' => 'sign-in method'];
    }

    public function toData(): SystemUserData
    {
        $usesDirectory = $this->boolean('LDAP');

        return new SystemUserData(
            firstName: $this->string('fname')->trim()->value(),
            lastName: $this->string('lname')->trim()->value(),
            email: $this->string('email')->trim()->value(),
            usesDirectory: $usesDirectory,
            password: $usesDirectory ? null : ($this->filled('password') ? $this->string('password')->value() : null),
            permissions: $this->permissions(),
            username: $this->has('username') ? $this->string('username')->trim()->value() : null,
        );
    }

    /**
     * @return list<SystemPermission>
     */
    protected function permissions(): array
    {
        $values = $this->array('permissions');

        return array_values(array_filter(array_map(
            static fn(mixed $value): ?SystemPermission => is_string($value) ? SystemPermission::tryFrom($value) : null,
            $values,
        )));
    }

    abstract protected function passwordIsRequired(): bool;

    protected function prepareForValidation(): void
    {
        $this->merge(['LDAP' => $this->boolean('LDAP'), 'permissions' => $this->input('permissions', [])]);
    }
}
