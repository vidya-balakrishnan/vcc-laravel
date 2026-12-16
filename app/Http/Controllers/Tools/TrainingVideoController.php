<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tools;

use App\Domain\Tools\TrainingVideo;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Factory as Filesystems;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Training videos for admins (.NET Tools/Videos, which linked straight to the files).
 */
final class TrainingVideoController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeAdmin($request);

        return view('tools.videos', ['videos' => TrainingVideo::cases()]);
    }

    /**
     * Streams the file; the browser can seek because Range requests are honoured.
     */
    public function show(Request $request, string $video, Filesystems $filesystems): BinaryFileResponse|Response
    {
        $this->authorizeAdmin($request);
        $found = TrainingVideo::tryFrom($video) ?? abort(404);
        $disk = $filesystems->disk('videos');

        if (! $disk->exists($found->fileName())) {
            return response()->view('tools.video-missing', ['video' => $found], 404);
        }

        return response()->file($disk->path($found->fileName()), ['Content-Type' => 'video/webm']);
    }

    private function authorizeAdmin(Request $request): void
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user->isAdmin(), 403);
    }
}
