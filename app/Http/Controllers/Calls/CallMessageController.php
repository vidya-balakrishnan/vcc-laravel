<?php

declare(strict_types=1);

namespace App\Http\Controllers\Calls;

use App\Application\Actions\Calls\ResolveCallScope;
use App\Application\Contracts\CallMessages;
use App\Domain\Calls\CallTimeZones;
use App\Exceptions\CallLogUnavailableException;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * An OpenAnswer message (.NET Calls/ViewMessage). .NET showed any message id to any signed-in user.
 */
final class CallMessageController extends Controller
{
    public function __invoke(Request $request, int $message, ResolveCallScope $resolveScope, CallMessages $messages): View|Response|string
    {
        /** @var User $user */
        $user = $request->user();
        $scope = $resolveScope->handle($user);

        try {
            $found = $messages->find($scope->site, $message);
        } catch (CallLogUnavailableException) {
            return response()->view('calls.unavailable', ['message' => 'The message could not be loaded from OpenAnswer right now. Please try again in a few minutes.'], 503);
        }

        abort_unless($found !== null && $scope->allows($found->accountNumber), 404);

        $zone = CallTimeZones::zone($request->string('tz')->value()) !== null ? $request->string('tz')->value() : (string) $scope->site->tz;
        $view = view('calls.message', ['message' => $found, 'siteZone' => (string) $scope->site->tz, 'timeZone' => $zone]);

        return $request->ajax() ? $view->fragment('details') : $view;
    }
}
