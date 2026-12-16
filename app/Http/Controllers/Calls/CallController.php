<?php

declare(strict_types=1);

namespace App\Http\Controllers\Calls;

use App\Application\Actions\Calls\ListCalls;
use App\Application\Actions\Calls\ResolveCallScope;
use App\Application\Contracts\SiteAccountDirectory;
use App\Application\DTOs\Calls\CallScope;
use App\Application\DTOs\ClientAccount;
use App\Exceptions\CallLogUnavailableException;
use App\Exceptions\SiteDirectoryUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Calls\CallFilterRequest;
use App\Models\User;
use Illuminate\View\View;

/**
 * The call log (.NET Calls/Index, loadCalls, loadCallCount).
 */
final class CallController extends Controller
{
    public function index(CallFilterRequest $request, ResolveCallScope $resolveScope, ListCalls $listCalls, SiteAccountDirectory $directory): View
    {
        /** @var User $user */
        $user = $request->user();
        $scope = $resolveScope->handle($user);
        $filters = $request->toFilters();

        try {
            $calls = $listCalls->handle($scope, $filters);
            $error = null;
        } catch (CallLogUnavailableException) {
            $calls = null;
            $error = 'Call data is unavailable right now. Please try again in a few minutes.';
        }

        return view('calls.index', [
            'scope' => $scope,
            'filters' => $filters,
            'calls' => $calls,
            'error' => $error,
            // The account list lives on the same server; don't wait for it again after a failure.
            'accounts' => $this->accountOptions($scope, $error === null ? $directory : null),
        ]);
    }

    /**
     * Admins pick from every account at the site; clients from their own (named when the directory answers).
     *
     * @return list<ClientAccount>
     */
    private function accountOptions(CallScope $scope, ?SiteAccountDirectory $directory): array
    {
        try {
            $known = $directory?->accounts($scope->site) ?? [];
        } catch (SiteDirectoryUnavailableException) {
            $known = [];
        }

        if ($scope->accounts === null) {
            return $known;
        }

        $names = [];
        foreach ($known as $account) {
            $names[$account->number] = $account->name;
        }

        return array_map(static fn(string $number): ClientAccount => new ClientAccount($number, $names[$number] ?? ''), $scope->accounts);
    }
}
