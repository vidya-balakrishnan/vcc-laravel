<?php

declare(strict_types=1);

use App\Exceptions\SiteDirectoryUnavailableException;
use App\Http\Middleware\RequireOpenAnswerSite;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['openanswer' => RequireOpenAnswerSite::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn(Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // A site's OpenAnswer server being down is already logged where it happened; show "try again later".
        $exceptions->map(SiteDirectoryUnavailableException::class, fn(SiteDirectoryUnavailableException $e) => new HttpException(503, $e->getMessage(), $e));
    })->create();
