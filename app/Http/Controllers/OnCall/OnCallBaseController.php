<?php

declare(strict_types=1);

namespace App\Http\Controllers\OnCall;

use App\Application\Actions\OnCall\ResolveOnCallScope;
use App\Application\Contracts\OnCallDirectory;
use App\Application\DTOs\Minders\MinderDid;
use App\Application\DTOs\OnCall\CallList;
use App\Application\DTOs\OnCall\OnCallScope;
use App\Exceptions\OnCallReadOnlyException;
use App\Exceptions\SiteDirectoryUnavailableException;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Shared checks of the On-Call pages: every record is reached through a DID of an account
 * the user may manage (.NET only checked that someone was signed in).
 */
abstract class OnCallBaseController extends Controller
{
    public function __construct(
        protected readonly OnCallDirectory $directory,
        private readonly ResolveOnCallScope $resolveScope,
    ) {}

    protected function scope(Request $request): OnCallScope
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless(ResolveOnCallScope::allows($user), 403);

        try {
            return $this->resolveScope->handle($user) ?? abort(403, 'Your account has no site.');
        } catch (SiteDirectoryUnavailableException) {
            abort(503, 'The OpenAnswer server for this site could not be reached. Please try again in a few minutes.');
        }
    }

    protected function did(OnCallScope $scope, int $didId): MinderDid
    {
        $did = $didId > 0 ? $this->directory->did($scope->site, $didId) : null;

        abort_unless($did !== null && $scope->allowsDid($did), 404);

        return $did;
    }

    /**
     * @return array{0: CallList, 1: MinderDid}
     */
    protected function callList(OnCallScope $scope, int $id): array
    {
        $list = $this->directory->callList($scope->site, $id) ?? abort(404);
        $did = $this->did($scope, $list->didId);

        abort_unless($did->account->id === $list->accountId, 404);

        return [$list, $did];
    }

    /**
     * Runs a change and returns to $url, or back with the read-only message.
     *
     * @param  callable(): mixed  $change
     */
    protected function changed(callable $change, string $url, string $status): RedirectResponse
    {
        try {
            $change();
        } catch (OnCallReadOnlyException $e) {
            return back()->withInput()->withErrors(['on_call' => $e->getMessage()]);
        } catch (SiteDirectoryUnavailableException) {
            return back()->withInput()->withErrors(['on_call' => 'The OpenAnswer server could not be reached, so nothing was saved. Please try again in a few minutes.']);
        }

        return redirect()->to($url)->with('status', $status);
    }

    protected static function pageUrl(MinderDid $did, string $tab = 'employees'): string
    {
        return route('on-call.index', ['account' => $did->account->id, 'did' => $did->id, 'tab' => $tab]);
    }
}
