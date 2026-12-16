<?php

declare(strict_types=1);

namespace App\Http\Controllers\Minders;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The Minders menu (.NET Minders/Index): message minders and system minders, for admins.
 */
final class MinderController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user->isAdmin(), 403);

        return view('minders.index');
    }
}
