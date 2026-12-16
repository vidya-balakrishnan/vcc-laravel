<?php

declare(strict_types=1);

use App\Infrastructure\Security\LegacyCipher;

it('encrypts and decrypts exactly like Helpers/Crypto.cs', function (): void {
    $cipher = new LegacyCipher('test-salt-not-real');

    expect($cipher->encrypt('Password123!'))->toBe('PMFmCzMapfUe+OzuyUlOOg==')
        ->and($cipher->decrypt('PMFmCzMapfUe+OzuyUlOOg=='))->toBe('Password123!')
        ->and($cipher->decrypt('39BpZEPzaS/SIVVjw6fl2aZKIkDVhdlabHh9RlOIa9o='))->toBe('ñandú-Ünïcode');
});

it('returns an empty string for values it cannot decrypt, as .NET did', function (): void {
    $cipher = new LegacyCipher('test-salt-not-real');

    expect($cipher->decrypt('not base64!!'))->toBe('')
        ->and($cipher->decrypt(''))->toBe('');
});
