<?php

declare(strict_types=1);

namespace App\Http\Controllers\Calls;

use App\Application\Actions\Calls\CanSeeCall;
use App\Application\Actions\Calls\ResolveCallScope;
use App\Application\Contracts\CallLog;
use App\Application\Contracts\RecordingSource;
use App\Application\DTOs\Calls\CallSegment;
use App\Exceptions\RecordingUnavailableException;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Plays or downloads a call or segment recording (.NET Calls/getRecUrl, DownLoad).
 * Needs the Recordings permission and the call's account; .NET served any recording id.
 */
final class CallRecordingController extends Controller
{
    public function __invoke(Request $request, string $call, ResolveCallScope $resolveScope, CanSeeCall $canSee, CallLog $calls, RecordingSource $recordings, ?string $segment = null): StreamedResponse|Response
    {
        /** @var User $user */
        $user = $request->user();
        $scope = $resolveScope->handle($user);

        abort_unless($scope->playRecordings && ($segment === null || $scope->viewSegments), 403);
        abort_unless($canSee->handle($scope, $call), 404);

        if ($segment !== null) {
            $owned = array_filter($calls->segments($scope->site, $call), static fn(CallSegment $s): bool => $s->recordingId === $segment);
            abort_if($owned === [], 404);
            $path = "/var/spool/asterisk/monitor/{$segment}.wav";
        } else {
            $path = $calls->recordingPath($scope->site, $call) ?? abort(404);
        }

        try {
            $recording = $recordings->open($scope->site, $path, $request->header('Range'));
        } catch (RecordingUnavailableException) {
            return response('This recording is not available on the recording server.', 404);
        }

        $headers = $recording->headers;

        if ($request->boolean('download')) {
            $headers['Content-Disposition'] = 'attachment; filename=' . $recording->fileName;
        }

        return response()->stream(static function () use ($recording): void {
            while (! $recording->body->eof()) {
                echo $recording->body->read(65536);
                flush();
            }
        }, $recording->status, $headers);
    }
}
