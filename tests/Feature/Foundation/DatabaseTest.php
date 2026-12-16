<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Schema;

it('builds the legacy VCC schema baseline in the testing database', function (): void {
    expect(config('database.default'))->toBe('sqlite')
        ->and(Schema::hasTable('users'))->toBeTrue()
        ->and(Schema::hasTable('sites'))->toBeTrue()
        ->and(Schema::hasColumns('users', ['username', 'password', 'fname', 'lname', 'type', 'site', 'LDAP', 'systemAdmins', 'modified']))->toBeTrue()
        ->and(Schema::hasTable('jobs'))->toBeFalse(); // Laravel needs no tables of its own in the shared database
});

it('persists models created through factories', function (): void {
    $user = User::factory()->create();

    $this->assertDatabaseHas('users', ['id' => $user->id, 'username' => $user->username]);
});

it('never exposes sensitive attributes when serialized', function (): void {
    $user = User::factory()->create();

    expect($user->toArray())->not->toHaveKeys(['password', 'remember_token']);
});

it('seeds the database', function (): void {
    $this->seed(DatabaseSeeder::class);

    $this->assertDatabaseHas('users', ['username' => 'admin', 'type' => 3, 'systemAdmins' => 1]);
    $this->assertDatabaseCount('sites', 2);
});
