<?php

declare(strict_types=1);

use App\Domain\Users\SystemPermission;
use App\Domain\Users\UserType;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('maps onto the existing legacy users table', function (): void {
    $user = User::factory()->systemAdmin()->create(['fname' => 'Ada', 'lname' => 'Lovelace']);

    expect($user->getTable())->toBe('users')
        ->and($user->type)->toBe(UserType::SystemAdmin)
        ->and($user->isSystemAdmin())->toBeTrue()
        ->and($user->fullName())->toBe('Ada Lovelace')
        ->and($user->modified)->not->toBeNull();
});

it('reads permission flags, treating legacy NULLs as not granted', function (): void {
    $user = User::factory()->systemAdmin()->create(['systemAdmins' => 1, 'manuals' => null]);

    expect($user->hasPermission(SystemPermission::ManageSystemAdmins))->toBeTrue()
        ->and($user->hasPermission(SystemPermission::ManageManuals))->toBeFalse();
});

it('stores passwords in the format the .NET portal can read', function (): void {
    $user = User::factory()->create(['password' => Hash::make('Secret#123')]);

    expect(Hash::check('Secret#123', $user->fresh()?->password))->toBeTrue();
});

it('never exposes the password when serialized', function (): void {
    expect(User::factory()->create()->toArray())->not->toHaveKey('password');
});

it('belongs to a home site', function (): void {
    $site = Site::factory()->create(['siteNum' => '062', 'siteName' => 'Atlanta']);
    $user = User::factory()->create(['site' => $site->id]);

    expect($user->homeSite?->label())->toBe('062 - Atlanta');
});

it('identifies the protected root account', function (): void {
    $root = User::factory()->systemAdmin()->create(['id' => User::ROOT_ID]);
    $other = User::factory()->systemAdmin()->create();

    expect($root->isRoot())->toBeTrue()
        ->and($other->isRoot())->toBeFalse();
});
