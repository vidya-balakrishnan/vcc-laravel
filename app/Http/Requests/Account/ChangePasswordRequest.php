<?php

declare(strict_types=1);

namespace App\Http\Requests\Account;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Change your own password. Unlike .NET, the current password is required, so a session
 * left open (or a forged request) can't take over the account.
 */
final class ChangePasswordRequest extends FormRequest
{
    /** Network (LDAP) accounts change their password in Active Directory, not here. */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->LDAP !== true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'max:128', 'confirmed', 'different:current_password', Password::min(8)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.current_password' => 'That is not your current password.',
            'password.different' => 'Choose a password that is different from your current one.',
        ];
    }

    public function newPassword(): string
    {
        return $this->string('password')->value();
    }
}
