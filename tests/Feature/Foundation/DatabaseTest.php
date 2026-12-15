<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Schema;

it('runs the migrations against the testing database', function (): void {
    expect(config('database.default'))->toBe('sqlite')
        ->and(Schema::hasTable('users'))->toBeTrue()
        ->and(Schema::hasTable('jobs'))->toBeTrue()
        ->and(Schema::hasTable('cache'))->toBeTrue();
});

it('persists models created through factories', function (): void {
    $user = User::factory()->create();

    $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => $user->email]);
});

it('never exposes sensitive attributes when serialized', function (): void {
    $user = User::factory()->create();

    expect($user->toArray())->not->toHaveKeys(['password', 'remember_token']);
});

it('seeds the database', function (): void {
    $this->seed(DatabaseSeeder::class);

    $this->assertDatabaseHas('users', ['email' => 'test@example.com']);
});
