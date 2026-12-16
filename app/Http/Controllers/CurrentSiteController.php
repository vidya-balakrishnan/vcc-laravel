<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Switches the site an account works in (.NET Admin/SetSite), kept in users.site like .NET.
 */
final class CurrentSiteController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $request->validate(['site' => ['required', 'integer']]);
        $siteId = $request->integer('site');

        /** @var User $user */
        $user = $request->user();

        abort_unless($user->canAccessSite($siteId), 403);

        $user->forceFill(['site' => $siteId])->save();

        return back()->with('status', 'Site changed.');
    }
}
