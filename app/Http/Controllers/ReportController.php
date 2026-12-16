<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Contracts\SecretCipher;
use App\Domain\Users\ClientPermission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Opens Pentaho reports already signed in (.NET Reports/Index).
 *
 * Like .NET, the browser posts the portal username and password to Pentaho's sign-in.
 * Safeguards over .NET: the password page is only served for a form POST from the
 * portal (never a link), is never cached, framed or sent as a referrer, and the
 * password is not otherwise shown or logged.
 */
final class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeReports($request);

        return view('reports.index', ['configured' => self::baseUrl() !== '']);
    }

    public function store(Request $request, SecretCipher $cipher): Response
    {
        $user = $this->authorizeReports($request);
        $base = self::baseUrl();
        $password = $base === '' ? '' : $cipher->decrypt((string) $user->password);

        return response()->view('reports.sign-in', [
            'configured' => $base !== '',
            'action' => $base . 'pentaho/j_spring_security_check',
            'loginUrl' => $base . 'pentaho/Login',
            'username' => $user->username,
            'password' => $password,
        ])->withHeaders([
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
            'Pragma' => 'no-cache',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    private function authorizeReports(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user->isAdmin() || $user->hasClientPermission(ClientPermission::Reports), 403);

        return $user;
    }

    private static function baseUrl(): string
    {
        $url = trim(config()->string('services.pentaho.reports_url', ''));

        return $url === '' ? '' : rtrim($url, '/') . '/';
    }
}
