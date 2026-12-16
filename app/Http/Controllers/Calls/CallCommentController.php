<?php

declare(strict_types=1);

namespace App\Http\Controllers\Calls;

use App\Application\Actions\Calls\CanSeeCall;
use App\Application\Actions\Calls\ResolveCallScope;
use App\Application\Actions\Calls\SaveCallComment;
use App\Application\DTOs\Calls\CallScope;
use App\Domain\Calls\CallTimeZones;
use App\Http\Controllers\Controller;
use App\Http\Requests\Calls\CallCommentRequest;
use App\Models\CallComment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The comment on a call (.NET Calls/GetComment, SaveComment).
 */
final class CallCommentController extends Controller
{
    public function edit(Request $request, string $call, ResolveCallScope $resolveScope, CanSeeCall $canSee): View|string
    {
        $scope = $this->scope($request, $call, $resolveScope, $canSee);
        $comment = CallComment::query()->where('site', $scope->site->id)->where('vcc_unique_id', $call)->first();
        $author = $comment === null ? null : User::query()->where('username', $comment->updated_by)->first();

        $view = view('calls.comment', [
            'callId' => $call,
            'comment' => $comment,
            'author' => $author?->fullName() ?: $comment?->updated_by,
            'timeZone' => CallTimeZones::zone($request->string('tz')->value()) !== null ? $request->string('tz')->value() : (string) $scope->site->tz,
        ]);

        return $request->ajax() ? $view->fragment('details') : $view;
    }

    public function update(CallCommentRequest $request, string $call, ResolveCallScope $resolveScope, CanSeeCall $canSee, SaveCallComment $save): RedirectResponse
    {
        $scope = $this->scope($request, $call, $resolveScope, $canSee);
        $comment = $save->handle($scope, $call, $request->comment());

        $status = match (true) {
            $comment === null => 'No comment saved.',
            $comment->comment === '' => 'Comment cleared.',
            default => 'Comment saved.',
        };

        return back()->with('status', $status);
    }

    private function scope(Request $request, string $call, ResolveCallScope $resolveScope, CanSeeCall $canSee): CallScope
    {
        /** @var User $user */
        $user = $request->user();
        $scope = $resolveScope->handle($user);

        abort_unless($canSee->handle($scope, $call), 404);

        return $scope;
    }
}
