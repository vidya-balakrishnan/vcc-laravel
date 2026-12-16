<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account;

use App\Application\Actions\Account\ChangePassword;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\ChangePasswordRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The signed-in user's own password (.NET ChangePass).
 */
final class PasswordController extends Controller
{
    public function edit(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('account.password', ['user' => $user]);
    }

    public function update(ChangePasswordRequest $request, ChangePassword $changePassword): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $changePassword->handle($user, $request->newPassword());
        $request->session()->regenerate();

        return redirect()->route('password.edit')->with('status', 'Your password has been changed.');
    }
}
