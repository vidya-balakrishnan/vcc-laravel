<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Application\Contracts\DirectoryAuthenticator;
use App\Exceptions\DirectoryUnavailableException;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class LoginRequest extends FormRequest
{
    private const int MAX_ATTEMPTS = 5;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @throws ValidationException
     */
    public function authenticate(DirectoryAuthenticator $directory): User
    {
        $this->ensureIsNotRateLimited();

        try {
            $authenticated = Auth::attempt($this->credentials());
        } catch (DirectoryUnavailableException) {
            throw ValidationException::withMessages(['username' => __('auth.directory_unavailable')]);
        }

        if (! $authenticated) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'username' => $this->isDirectoryOnlyAccount($directory) ? __('auth.directory_only') : __('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        /** @var User */
        return Auth::user();
    }

    public function password(): string
    {
        return $this->string('password')->value();
    }

    /**
     * @return array{username: string, password: string}
     */
    private function credentials(): array
    {
        return ['username' => $this->string('username')->trim()->value(), 'password' => $this->password()];
    }

    /**
     * The .NET portal admitted Active Directory users who have no portal account
     * (Tools only). They cannot use this portal yet, so tell them why.
     */
    private function isDirectoryOnlyAccount(DirectoryAuthenticator $directory): bool
    {
        $username = $this->credentials()['username'];

        if (User::query()->whereUsername($username)->exists()) {
            return false;
        }

        try {
            return $directory->authenticate($username, $this->password());
        } catch (DirectoryUnavailableException) {
            return false;
        }
    }

    /**
     * @throws ValidationException
     */
    private function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'username' => __('auth.throttle', ['seconds' => $seconds, 'minutes' => (int) ceil($seconds / 60)]),
        ]);
    }

    private function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('username')->trim()->value()) . '|' . $this->ip());
    }
}
