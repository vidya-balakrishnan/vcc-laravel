<?php

declare(strict_types=1);

namespace App\Http\Controllers\Calls;

use App\Application\Actions\Calls\CanSeeCall;
use App\Application\Actions\Calls\ResolveCallScope;
use App\Application\Contracts\CallLog;
use App\Domain\Calls\CallTimeZones;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The segment log of a call (.NET Calls/loadSegments), for admins and clients with "Call segment logs".
 */
final class CallSegmentsController extends Controller
{
    public function __invoke(Request $request, string $call, ResolveCallScope $resolveScope, CanSeeCall $canSee, CallLog $calls): View|string
    {
        /** @var User $user */
        $user = $request->user();
        $scope = $resolveScope->handle($user);

        abort_unless($scope->viewSegments, 403);
        abort_unless($canSee->handle($scope, $call), 404);

        $view = view('calls.segments', [
            'scope' => $scope,
            'callId' => $call,
            'segments' => $calls->segments($scope->site, $call),
            'timeZone' => CallTimeZones::zone($request->string('tz')->value()) !== null ? $request->string('tz')->value() : (string) $scope->site->tz,
        ]);

        return $request->ajax() ? $view->fragment('details') : $view;
    }
}
