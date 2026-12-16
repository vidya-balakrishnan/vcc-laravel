<?php

declare(strict_types=1);

use App\Infrastructure\Security\LegacyPasswordHasher;

/*
| The live .NET portal stores passwords with Helpers/Crypto.cs:
| AES-128-CBC, key = PBKDF2-SHA1(IVa bytes, salt, 1000 iterations), IV = key,
| PKCS7, base64. These vectors were produced with an independent Python
| implementation that round-trips all 3,579 passwords in the vcc_portal dump.
*/

const TEST_SALT = 'test-salt-not-real';

function legacyHasher(bool $writeLegacy = true): LegacyPasswordHasher
{
    return new LegacyPasswordHasher(salt: TEST_SALT, writeLegacy: $writeLegacy, bcryptRounds: 4);
}

it('produces the exact ciphertext the .NET portal stores', function (string $plain, string $stored): void {
    expect(legacyHasher()->make($plain))->toBe($stored);
})->with([
    ['Password123!', 'PMFmCzMapfUe+OzuyUlOOg=='],
    ['answernet', 'w4Xiv+lHG8kc8cU7bDymGA=='],
    ['ñandú-Ünïcode', '39BpZEPzaS/SIVVjw6fl2aZKIkDVhdlabHh9RlOIa9o='],
    ['aaaaaaaaaaaaaaaa', '2tn8Qcnvdj26DK2EtpeucMh/Ma5BErkQ+fTRQ6A1ars='],
]);

it('verifies passwords stored by the .NET portal', function (): void {
    $hasher = legacyHasher();

    expect($hasher->check('Password123!', 'PMFmCzMapfUe+OzuyUlOOg=='))->toBeTrue()
        ->and($hasher->check('password123!', 'PMFmCzMapfUe+OzuyUlOOg=='))->toBeFalse()
        ->and($hasher->check('Password123!', ''))->toBeFalse()
        ->and($hasher->check('Password123!', null))->toBeFalse()
        ->and($hasher->check('', 'PMFmCzMapfUe+OzuyUlOOg=='))->toBeFalse();
});

it('keeps writing the legacy format while the .NET portal shares the database', function (): void {
    $hasher = legacyHasher(writeLegacy: true);

    expect($hasher->make('Secret#1'))->not->toStartWith('$2y$')
        ->and($hasher->needsRehash('PMFmCzMapfUe+OzuyUlOOg=='))->toBeFalse();
});

it('switches to bcrypt and upgrades legacy values once .NET is retired', function (): void {
    $hasher = legacyHasher(writeLegacy: false);
    $hash = $hasher->make('Secret#1');

    expect($hash)->toStartWith('$2y$')
        ->and($hasher->check('Secret#1', $hash))->toBeTrue()
        ->and($hasher->check('Password123!', 'PMFmCzMapfUe+OzuyUlOOg=='))->toBeTrue()
        ->and($hasher->needsRehash('PMFmCzMapfUe+OzuyUlOOg=='))->toBeTrue()
        ->and($hasher->needsRehash($hash))->toBeFalse();
});

it('refuses to run without the legacy salt', function (): void {
    new LegacyPasswordHasher(salt: '', writeLegacy: true);
})->throws(InvalidArgumentException::class);
