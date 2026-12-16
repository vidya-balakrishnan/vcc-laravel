<?php

declare(strict_types=1);

namespace App\Http\Requests\SystemUsers;

use App\Models\User;
use Closure;

final class StoreSystemUserRequest extends SystemUserRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'username' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Za-z0-9._@-]+$/',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && User::query()->whereUsername($value)->exists()) {
                        $fail('This username is already taken.');
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['username.regex' => 'Usernames may only contain letters, numbers, dots, dashes, underscores and @.'];
    }

    protected function passwordIsRequired(): bool
    {
        return ! $this->boolean('LDAP');
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['username' => $this->string('username')->trim()->value()]);
    }
}
