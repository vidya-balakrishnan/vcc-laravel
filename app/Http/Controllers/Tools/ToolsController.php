<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tools;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The Tools menu (.NET Tools/Index): admins get every tool, clients the manuals.
 */
final class ToolsController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('tools.index', ['admin' => $user->isAdmin(), 'legacyUrl' => config()->string('vcc.legacy_url', '')]);
    }
}
