<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Manual;
use Illuminate\Contracts\Filesystem\Factory as Filesystems;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Opens a manual's PDF inline (.NET ViewDocController), for any account its audience allows.
 */
final class ManualFileController extends Controller
{
    public function __invoke(Manual $manual, Filesystems $filesystems): StreamedResponse
    {
        Gate::authorize('open', $manual);

        $disk = $filesystems->disk('manuals');
        $file = basename((string) $manual->fileName);

        abort_if($file === '' || ! $disk->exists($file), 404, 'This manual file is missing.');

        return $disk->response($file, $file, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ], 'inline');
    }
}
