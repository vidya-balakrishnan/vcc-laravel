<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tools;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * VCQ monitors (.NET Tools/VCQMonitors, which has a heading and no content yet).
 */
final class VcqMonitorController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user->isAdmin(), 403);

        return view('tools.vcq-monitors');
    }
}
