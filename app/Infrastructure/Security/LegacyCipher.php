<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Application\Contracts\SecretCipher;
use InvalidArgumentException;

/**
 * Reversible cipher of the legacy .NET portal (Helpers/Crypto.cs), used for
 * users.password and the per-site database passwords in `sites` (oaPass, xcallyPass).
 *
 * AES-128-CBC, key = PBKDF2-SHA1(IVa bytes, salt, 1000 iterations), IV = key, base64.
 */
final readonly class LegacyCipher implements SecretCipher
{
    /** Bytes of `IVa` in Helpers/Crypto.cs; used as the PBKDF2 password. */
    private const string KEY_MATERIAL = "\x0b\x0c\x0d\x0e\x0f\x11\x11\x12\x13\x14\x0e\x16\x17";

    private const string CIPHER = 'aes-128-cbc';

    private string $key;

    public function __construct(#[\SensitiveParameter] string $salt)
    {
        if ($salt === '') {
            throw new InvalidArgumentException('The legacy password salt (LEGACY_PASSWORD_SALT) is not configured.');
        }

        $this->key = hash_pbkdf2('sha1', self::KEY_MATERIAL, $salt, 1000, 16, true);
    }

    public function encrypt(#[\SensitiveParameter] string $value): string
    {
        return base64_encode((string) openssl_encrypt($value, self::CIPHER, $this->key, OPENSSL_RAW_DATA, $this->key));
    }

    /**
     * Like Crypto.Decrypt, returns an empty string when the value cannot be decrypted.
     */
    public function decrypt(string $value): string
    {
        $raw = base64_decode($value, true);

        if ($raw === false || $raw === '') {
            return '';
        }

        $plain = openssl_decrypt($raw, self::CIPHER, $this->key, OPENSSL_RAW_DATA, $this->key);

        return $plain === false ? '' : $plain;
    }
}
