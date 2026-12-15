<?php

declare(strict_types=1);

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Resources\Json\JsonResource;

/*
|--------------------------------------------------------------------------
| Architecture rules
|--------------------------------------------------------------------------
|
| These tests enforce the layering described in README.md. They run as part
| of `composer test`, so a dependency pointing the wrong way fails the build.
|
*/

arch('php preset')->preset()->php();

arch('security preset')->preset()->security();

arch('laravel conventions')->preset()->laravel()->ignoring('App\Domain');

arch('every file declares strict types')
    ->expect('App')
    ->toUseStrictTypes();

arch('domain layer is framework-agnostic and depends on nothing outward')
    ->expect('App\Domain')
    ->not->toUse([
        'App\Application',
        'App\Infrastructure',
        'App\Http',
        'App\Models',
        'Illuminate\Http',
        'Illuminate\Database',
        'Illuminate\Support\Facades',
    ]);

arch('application layer does not depend on delivery or infrastructure')
    ->expect('App\Application')
    ->not->toUse(['App\Http', 'App\Infrastructure']);

arch('business layers log through the PSR-3 LoggerInterface, not the facade')
    ->expect(['App\Application', 'App\Infrastructure'])
    ->not->toUse('Illuminate\Support\Facades\Log');

arch('contracts are interfaces')
    ->expect('App\Application\Contracts')
    ->toBeInterfaces();

arch('DTOs are immutable value carriers')
    ->expect('App\Application\DTOs')
    ->toBeFinal()
    ->toBeReadonly();

arch('actions are single-purpose and expose handle()')
    ->expect('App\Application\Actions')
    ->toBeClasses()
    ->toBeFinal()
    ->toHaveMethod('handle');

arch('HTTP layer depends on contracts, never on infrastructure')
    ->expect('App\Http')
    ->not->toUse('App\Infrastructure');

arch('controllers stay thin and never query the database directly')
    ->expect('App\Http\Controllers')
    ->not->toUse(['Illuminate\Support\Facades\DB', 'Illuminate\Database\Query\Builder']);

arch('form requests validate input')
    ->expect('App\Http\Requests')
    ->toExtend(FormRequest::class)
    ->toHaveMethod('rules');

arch('API resources format responses')
    ->expect('App\Http\Resources')
    ->toExtend(JsonResource::class)
    ->toHaveSuffix('Resource');

arch('policies follow naming conventions')
    ->expect('App\Policies')
    ->toHaveSuffix('Policy');
