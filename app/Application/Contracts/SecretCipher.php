<?php

declare(strict_types=1);

namespace App\Application\Contracts;

/**
 * Reversible encryption for secrets the legacy portal must also read (site database passwords).
 */
interface SecretCipher
{
    public function encrypt(#[\SensitiveParameter] string $value): string;

    public function decrypt(string $value): string;
}
