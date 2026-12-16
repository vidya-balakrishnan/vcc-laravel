<?php

declare(strict_types=1);

namespace App\Http\Controllers\Minders;

use App\Application\Actions\Minders\DeleteMessageMinder;
use App\Application\Actions\Minders\SaveMessageMinder;
use App\Application\Contracts\MessageMinders;
use App\Application\DTOs\Minders\MessageMinder;
use App\Application\DTOs\Minders\MinderDid;
use App\Exceptions\DuplicateMinderException;
use App\Exceptions\MindersReadOnlyException;
use App\Exceptions\SiteDirectoryUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Minders\MessageMinderRequest;
use App\Models\Site;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Message minders of the current site (.NET Minders/Message, loadDIDs, loadMinders, saveMinder, deleteMinder).
 * .NET only checked that someone was signed in on these calls; here they are for admins
 * and limited to DIDs of the site's own OpenAnswer database.
 */
final class MessageMinderController extends Controller
{
    public function index(Request $request, MessageMinders $minders): View
    {
        $site = $this->site($request);
        $accountId = $request->integer('account');
        $didId = $request->integer('did');

        try {
            $accounts = $minders->accounts($site);
            $dids = $accountId > 0 ? $minders->dids($site, $accountId) : [];
            $did = $didId > 0 ? $minders->did($site, $didId) : null;
            $did = $did !== null && $did->account->id === $accountId ? $did : null;
            $list = $did !== null ? $minders->forDid($site, $did->id) : [];
            $error = null;
        } catch (SiteDirectoryUnavailableException) {
            [$accounts, $dids, $did, $list] = [[], [], null, []];
            $error = 'The OpenAnswer server for this site could not be reached. Please try again in a few minutes.';
        }

        return view('minders.message.index', [
            'site' => $site,
            'accounts' => $accounts,
            'accountId' => $accountId,
            'dids' => self::uniqueDids($dids),
            'did' => $did,
            'minders' => $list,
            'error' => $error,
        ]);
    }

    public function create(Request $request, MessageMinders $minders): View
    {
        $site = $this->site($request);
        $did = $minders->did($site, $request->integer('did')) ?? abort(404);

        return $this->form($site, $did, null, $minders);
    }

    public function store(MessageMinderRequest $request, MessageMinders $minders, SaveMessageMinder $save): RedirectResponse
    {
        $site = $this->site($request);
        $did = $minders->did($site, $request->integer('did')) ?? abort(404);
        $data = $request->validateAgainst($minders->callTypes($site, $did->id), $minders->contacts($site, $did->id));

        return $this->saved(fn() => $save->handle($site, $did, $data), $did, 'Minder added.');
    }

    public function edit(Request $request, int $messageMinder, MessageMinders $minders): View
    {
        $site = $this->site($request);
        [$minder, $did] = $this->owned($site, $messageMinder, $minders);

        return $this->form($site, $did, $minder, $minders);
    }

    public function update(MessageMinderRequest $request, int $messageMinder, MessageMinders $minders, SaveMessageMinder $save): RedirectResponse
    {
        $site = $this->site($request);
        [$minder, $did] = $this->owned($site, $messageMinder, $minders);
        $data = $request->validateAgainst($minders->callTypes($site, $did->id), $minders->contacts($site, $did->id));

        return $this->saved(fn() => $save->handle($site, $did, $data, $minder), $did, 'Changes saved.');
    }

    public function destroy(Request $request, int $messageMinder, MessageMinders $minders, DeleteMessageMinder $delete): RedirectResponse
    {
        $site = $this->site($request);
        [$minder, $did] = $this->owned($site, $messageMinder, $minders);

        try {
            $delete->handle($site, $minder);
        } catch (MindersReadOnlyException $e) {
            return back()->withErrors(['minders' => $e->getMessage()]);
        }

        return redirect()->to(self::listUrl($did))->with('status', 'Minder deleted.');
    }

    private function form(Site $site, MinderDid $did, ?MessageMinder $minder, MessageMinders $minders): View
    {
        return view($minder === null ? 'minders.message.create' : 'minders.message.edit', [
            'site' => $site,
            'did' => $did,
            'minder' => $minder,
            'callTypes' => $minders->callTypes($site, $did->id),
            'contacts' => $minders->contacts($site, $did->id),
        ]);
    }

    /**
     * @param  callable(): int  $save
     */
    private function saved(callable $save, MinderDid $did, string $status): RedirectResponse
    {
        try {
            $save();
        } catch (MindersReadOnlyException $e) {
            return back()->withInput()->withErrors(['minders' => $e->getMessage()]);
        } catch (DuplicateMinderException $e) {
            return back()->withInput()->withErrors(['call_type' => $e->getMessage()]);
        }

        return redirect()->to(self::listUrl($did))->with('status', $status);
    }

    /**
     * The minder and its DID, when the DID is in this site's OpenAnswer database.
     *
     * @return array{0: MessageMinder, 1: MinderDid}
     */
    private function owned(Site $site, int $id, MessageMinders $minders): array
    {
        $minder = $minders->find($site, $id) ?? abort(404);
        $did = $minders->did($site, $minder->didId) ?? abort(404);

        abort_unless($did->account->id === $minder->accountId, 404);

        return [$minder, $did];
    }

    private function site(Request $request): Site
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user->isAdmin(), 403);

        return Site::query()->find($user->site) ?? abort(403, 'Your account has no site.');
    }

    private static function listUrl(MinderDid $did): string
    {
        return route('minders.message.index', ['account' => $did->account->id, 'did' => $did->id]);
    }

    /**
     * A DID with several numbers is listed once per number, as in .NET; identical rows are merged.
     *
     * @param  list<MinderDid>  $dids
     *
     * @return list<MinderDid>
     */
    private static function uniqueDids(array $dids): array
    {
        $unique = [];

        foreach ($dids as $did) {
            $unique["{$did->id}:{$did->number}"] ??= $did;
        }

        return array_values($unique);
    }
}
