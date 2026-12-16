<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Default Hash Driver
    |--------------------------------------------------------------------------
    |
    | "vcc" verifies and writes passwords in the format of the legacy .NET
    | portal (see App\Infrastructure\Security\LegacyPasswordHasher), because
    | both applications share the same `users` table during the migration.
    |
    */

    'driver' => env('HASH_DRIVER', 'vcc'),

    'vcc' => [
        // appSettings "salt" from the .NET Web.config. Secret: keep it in .env only.
        'salt' => env('LEGACY_PASSWORD_SALT', ''),

        // Keep true while the .NET portal still authenticates against `users`.
        // When false, new passwords are bcrypt and legacy ones upgrade on login.
        'write_legacy' => (bool) env('LEGACY_PASSWORD_WRITE', true),
    ],

    'bcrypt' => [
        'rounds' => (int) env('BCRYPT_ROUNDS', 12),
        'verify' => true,
        'limit' => null,
    ],

    'argon' => [
        'memory' => 65536,
        'threads' => 1,
        'time' => 4,
        'verify' => true,
    ],

    'rehash_on_login' => true,

];
