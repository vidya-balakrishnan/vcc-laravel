<?php

declare(strict_types=1);

use Illuminate\Support\Arr;

/*
| The .NET portal (Web.config) talks to several databases. Laravel reuses the
| same set as named connections, configured only through environment variables.
*/

const LEGACY_CONNECTIONS = [
    // connection => [env prefix, driver]
    'oa' => ['OA_DB', 'mysql'],
    'xcally' => ['XCALLY_DB', 'mysql'],
    'motion' => ['MOTION_DB', 'mysql'],
    'minders' => ['MINDERS_DB', 'mysql'],
    'replication' => ['REPLICATION_DB', 'mysql'],
    'callscripter' => ['CALLSCRIPTER_DB', 'sqlsrv'],
];

/**
 * Load config/database.php with the given environment, restoring it afterwards.
 *
 * @param  array<string, string|null>  $env  null removes the variable
 *
 * @return array<string, mixed>
 */
function databaseConfigWith(array $env): array
{
    $saved = [];

    foreach ($env as $key => $value) {
        $saved[$key] = [getenv($key), $_ENV[$key] ?? null, $_SERVER[$key] ?? null];

        if ($value === null) {
            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);
        } else {
            putenv("{$key}={$value}");
            $_ENV[$key] = $_SERVER[$key] = $value;
        }
    }

    try {
        return require base_path('config/database.php');
    } finally {
        foreach ($saved as $key => [$getenv, $envValue, $serverValue]) {
            $getenv === false ? putenv($key) : putenv("{$key}={$getenv}");
            $envValue === null ? Arr::forget($_ENV, $key) : $_ENV[$key] = $envValue;
            $serverValue === null ? Arr::forget($_SERVER, $key) : $_SERVER[$key] = $serverValue;
        }
    }
}

it('defines a connection for every database the .NET portal uses', function (string $name, string $prefix, string $driver): void {
    $config = databaseConfigWith([
        "{$prefix}_HOST" => 'db.example.test',
        "{$prefix}_PORT" => '3307',
        "{$prefix}_DATABASE" => 'legacy_db',
        "{$prefix}_USERNAME" => 'legacy_user',
        "{$prefix}_PASSWORD" => 'legacy_secret',
    ]);

    expect($config['connections'][$name])->toMatchArray([
        'driver' => $driver,
        'host' => 'db.example.test',
        'port' => '3307',
        'database' => 'legacy_db',
        'username' => 'legacy_user',
        'password' => 'legacy_secret',
    ]);
})->with(array_map(
    static fn(array $def, string $name): array => [$name, ...$def],
    LEGACY_CONNECTIONS,
    array_keys(LEGACY_CONNECTIONS),
));

it('hardcodes no credentials for any connection', function (): void {
    $unset = [];
    foreach ([...array_column(LEGACY_CONNECTIONS, 0), 'DB'] as $prefix) {
        foreach (['HOST', 'DATABASE', 'USERNAME', 'PASSWORD'] as $suffix) {
            $unset["{$prefix}_{$suffix}"] = null;
        }
    }

    $config = databaseConfigWith($unset);

    foreach ([...array_keys(LEGACY_CONNECTIONS), 'mysql', 'mariadb'] as $name) {
        expect($config['connections'][$name]['password'])->toBe('', "{$name} has a default password");
    }
});

it('never points legacy connections at real servers during tests', function (): void {
    foreach (array_keys(LEGACY_CONNECTIONS) as $name) {
        expect(config("database.connections.{$name}.host"))->toBe('', "{$name} host must be blank in tests");
    }
});

it('gives up on unreachable legacy servers within seconds, not after the PHP time limit', function (): void {
    $config = databaseConfigWith([]);

    foreach (array_keys(LEGACY_CONNECTIONS) as $name) {
        if (($config['connections'][$name]['driver'] ?? '') === 'mysql') {
            expect($config['connections'][$name]['options'][PDO::ATTR_TIMEOUT] ?? null)->toBe(5, "{$name} connect timeout");
        }
    }
});

it('talks to OpenAnswer servers in utf8, which their old MySQL understands (utf8mb4 is rejected)', function (): void {
    $config = databaseConfigWith([]);

    expect($config['connections']['oa'])->charset->toBe('utf8')->collation->toBe('utf8_general_ci');
});

it('gives up on an unreachable Call Scripter server within seconds', function (): void {
    $config = databaseConfigWith([]);

    expect($config['connections']['callscripter']['login_timeout'] ?? null)->toBe(5);
});
