<?php

declare(strict_types=1);

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\Eloquent\MissingAttributeException;
use Illuminate\Support\Facades\Date;

it('uses immutable dates throughout the application', function (): void {
    expect(Date::now())->toBeInstanceOf(CarbonImmutable::class)
        ->and(now())->toBeInstanceOf(CarbonImmutable::class);
});

it('throws when accessing attributes that were not retrieved', function (): void {
    User::factory()->create();

    $user = User::query()->select('id')->firstOrFail();

    expect(fn() => $user->email)->toThrow(MissingAttributeException::class);
});

it('throws instead of silently discarding non-fillable attributes', function (): void {
    expect(fn() => new User(['name' => 'Jane', 'is_admin' => true]))
        ->toThrow(MassAssignmentException::class);
});

it('ends idle sessions after four hours, like the .NET portal', function (): void {
    expect(config('session.lifetime'))->toBe(240)
        ->and(config('session.expire_on_close'))->toBeFalse()
        ->and(config('session.http_only'))->toBeTrue();
});
