<?php

declare(strict_types=1);

namespace App\Http\Controllers\Calls;

use App\Application\Actions\Calls\CanSeeCall;
use App\Application\Actions\Calls\ResolveCallScope;
use App\Application\Contracts\CallScripts;
use App\Exceptions\CallLogUnavailableException;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Call Scripter fields of a call (.NET Calls/ViewCSData, which anyone could call for any call id).
 */
final class CallScriptController extends Controller
{
    public function __invoke(Request $request, string $call, ResolveCallScope $resolveScope, CanSeeCall $canSee, CallScripts $scripts): View|Response|string
    {
        /** @var User $user */
        $user = $request->user();
        $scope = $resolveScope->handle($user);

        abort_unless($canSee->handle($scope, $call), 404);

        try {
            $fields = $scripts->fields($call);
        } catch (CallLogUnavailableException) {
            return response()->view('calls.unavailable', ['message' => 'Call Scripter is not available right now. Please try again in a few minutes.'], 503);
        }

        $view = view('calls.script', ['callId' => $call, 'fields' => $fields]);

        return $request->ajax() ? $view->fragment('details') : $view;
    }
}
