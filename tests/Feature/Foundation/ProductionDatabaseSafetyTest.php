<?php

declare(strict_types=1);

use App\Exceptions\ProtectedDatabaseException;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Artisan;

/*
| The real VCC database is production data and the source of truth.
| When `database.protected` is on (the default), nothing that can create,
| alter, seed or wipe schema may run through Artisan.
*/

beforeEach(function (): void {
    // Outside unit tests Laravel forwards Symfony console events to CommandStarting;
    // enable the same wiring here so Artisan::call behaves like the real CLI.
    $kernel = app(Kernel::class);
    assert($kernel instanceof ConsoleKernel);
    $kernel->rerouteSymfonyCommandEvents();
});

it('protects the database unless DB_PROTECTED is explicitly false', function (): void {
    expect(config('database.protected'))->toBeFalse(); // phpunit.xml turns it off for the in-memory test DB

    $original = [getenv('DB_PROTECTED'), $_ENV['DB_PROTECTED'] ?? null, $_SERVER['DB_PROTECTED'] ?? null];
    putenv('DB_PROTECTED');
    unset($_ENV['DB_PROTECTED'], $_SERVER['DB_PROTECTED']);

    try {
        $config = require base_path('config/database.php');
        expect($config['protected'])->toBeTrue();
    } finally {
        putenv('DB_PROTECTED=' . $original[0]);
        $_ENV['DB_PROTECTED'] = $original[1];
        $_SERVER['DB_PROTECTED'] = $original[2];
    }
});

it('refuses schema and data changing commands on a protected database', function (string $command): void {
    config(['database.protected' => true]);

    expect(fn() => Artisan::call($command))
        ->toThrow(ProtectedDatabaseException::class);
})->with([
    'migrate',
    'migrate:install',
    'migrate:fresh',
    'migrate:refresh',
    'migrate:reset',
    'migrate:rollback',
    'db:wipe',
    'db:seed',
]);

it('still allows read-only inspection commands on a protected database', function (): void {
    config(['database.protected' => true]);

    expect(Artisan::call('migrate:status'))->toBeInt();
});

it('never lets the test suite run against anything but in-memory SQLite', function (): void {
    expect(config('database.default'))->toBe('sqlite')
        ->and(config('database.connections.sqlite.database'))->toBe(':memory:');
});

it('needs no Laravel tables in the shared database by default', function (): void {
    $config = fn(string $file): array => require base_path("config/{$file}.php");

    expect($config('cache')['default'])->not->toBe('database')
        ->and($config('session')['driver'])->not->toBe('database')
        ->and($config('queue')['default'])->not->toBe('database');
});
