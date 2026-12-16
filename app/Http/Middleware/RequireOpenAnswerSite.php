<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * On-Call and Minders work on the current site's OpenAnswer database. On a site without
 * one (.NET hid both menu items there) the pages explain that instead of failing.
 */
final class RequireOpenAnswerSite
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $site = $user instanceof User ? $user->homeSite : null;

        if ($site !== null && ! $site->hasOpenAnswer()) {
            return response()->view('site-without-openanswer', ['site' => $site], 404);
        }

        return $next($request);
    }
}
