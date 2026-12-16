<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use Illuminate\Contracts\Hashing\Hasher;
use InvalidArgumentException;

/**
 * Password hasher compatible with the legacy .NET portal (Helpers/Crypto.cs).
 *
 * The .NET portal stores passwords as AES-128-CBC ciphertext (key derived with
 * PBKDF2-SHA1 from a fixed byte sequence and the configured salt, IV = key).
 * While both applications share the `users` table, new passwords must stay in
 * that format so either application can verify them. Once .NET is retired,
 * set `writeLegacy` to false: new passwords become bcrypt, and legacy values
 * are upgraded transparently on the next successful login (rehash_on_login).
 */
final readonly class LegacyPasswordHasher implements Hasher
{
    /** Bytes of `IVa` in Helpers/Crypto.cs; used as the PBKDF2 password. */
    private const string KEY_MATERIAL = "\x0b\x0c\x0d\x0e\x0f\x11\x11\x12\x13\x14\x0e\x16\x17";

    private const string CIPHER = 'aes-128-cbc';

    private string $key;

    public function __construct(
        string $salt,
        private bool $writeLegacy,
        private int $bcryptRounds = 12,
    ) {
        if ($salt === '') {
            throw new InvalidArgumentException('The legacy password salt (LEGACY_PASSWORD_SALT) is not configured.');
        }

        $this->key = hash_pbkdf2('sha1', self::KEY_MATERIAL, $salt, 1000, 16, true);
    }

    /**
     * @return array<string, mixed>
     */
    public function info($hashedValue): array
    {
        if ($this->isBcrypt((string) $hashedValue)) {
            return password_get_info((string) $hashedValue);
        }

        return ['algo' => 'vcc-legacy-aes', 'algoName' => 'vcc-legacy-aes', 'options' => []];
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public function make(#[\SensitiveParameter] $value, array $options = []): string
    {
        if ($this->writeLegacy) {
            return $this->encrypt((string) $value);
        }

        return password_hash((string) $value, PASSWORD_BCRYPT, ['cost' => $this->bcryptRounds]);
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public function check(#[\SensitiveParameter] $value, $hashedValue, array $options = []): bool
    {
        $value = (string) $value;
        $hashedValue = (string) $hashedValue;

        if ($value === '' || $hashedValue === '') {
            return false;
        }

        if ($this->isBcrypt($hashedValue)) {
            return password_verify($value, $hashedValue);
        }

        return hash_equals($hashedValue, $this->encrypt($value));
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public function needsRehash($hashedValue, array $options = []): bool
    {
        $hashedValue = (string) $hashedValue;

        if ($this->writeLegacy) {
            return false;
        }

        return ! $this->isBcrypt($hashedValue)
            || password_needs_rehash($hashedValue, PASSWORD_BCRYPT, ['cost' => $this->bcryptRounds]);
    }

    private function encrypt(string $value): string
    {
        $cipherText = openssl_encrypt($value, self::CIPHER, $this->key, OPENSSL_RAW_DATA, $this->key);

        return base64_encode((string) $cipherText);
    }

    private function isBcrypt(string $hashedValue): bool
    {
        return str_starts_with($hashedValue, '$2y$') || str_starts_with($hashedValue, '$2b$');
    }
}
