<?php

declare(strict_types=1);

namespace App\Http\Requests\Users;

use App\Application\DTOs\AccountDetails;
use App\Domain\Users\AccountKind;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Password;

/**
 * Validation shared by every account form: personal details, username and password.
 *
 * Subclasses say which kind of account they manage and which route parameter
 * holds the account being edited (absent when creating).
 */
abstract class AccountRequest extends FormRequest
{
    abstract protected function kind(): AccountKind;

    abstract protected function routeParameter(): string;

    /** Network (LDAP) sign-in is offered for admin accounts, not clients. */
    protected function allowsDirectorySignIn(): bool
    {
        return true;
    }

    public function authorize(): bool
    {
        // Gate::authorize keeps the policy's 404 for hidden accounts (a bool would turn it into 403).
        $this->target() === null
            ? Gate::authorize('create', [User::class, $this->kind()])
            : Gate::authorize('update', $this->target());

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $usesDirectory = $this->allowsDirectorySignIn() && $this->boolean('LDAP');
        $creating = $this->target() === null;

        return [
            'fname' => ['required', 'string', 'max:50'],
            'lname' => ['required', 'string', 'max:50'],
            'email' => ['required', 'string', 'email', 'max:100'],
            'LDAP' => ['boolean'],
            'username' => $creating ? $this->usernameRules() : ['exclude'],
            'password' => $usesDirectory
                ? ['exclude']
                : [$creating ? 'required' : 'nullable', 'string', 'max:128', 'confirmed', Password::min(8)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['fname' => 'first name', 'lname' => 'last name', 'LDAP' => 'sign-in method'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['username.regex' => 'Usernames may only contain letters, numbers, dots, dashes, underscores and @.'];
    }

    public function accountDetails(): AccountDetails
    {
        $usesDirectory = $this->allowsDirectorySignIn() && $this->boolean('LDAP');

        return new AccountDetails(
            firstName: $this->string('fname')->trim()->value(),
            lastName: $this->string('lname')->trim()->value(),
            email: $this->string('email')->trim()->value(),
            usesDirectory: $usesDirectory,
            password: ! $usesDirectory && $this->filled('password') ? $this->string('password')->value() : null,
            username: $this->target() === null ? $this->string('username')->trim()->value() : $this->target()->username,
        );
    }

    protected function target(): ?User
    {
        $target = $this->route($this->routeParameter());

        return $target instanceof User ? $target : null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['username' => $this->string('username')->trim()->value()]);
    }

    /**
     * @return list<mixed>
     */
    private function usernameRules(): array
    {
        return [
            'required',
            'string',
            'max:50',
            'regex:/^[A-Za-z0-9._@-]+$/',
            static function (string $attribute, mixed $value, Closure $fail): void {
                if (is_string($value) && User::query()->whereUsername($value)->exists()) {
                    $fail('This username is already taken.');
                }
            },
        ];
    }
}
