<?php

declare(strict_types=1);

namespace App\Http\Controllers\Minders;

use App\Application\Actions\Minders\DeleteSystemMinder;
use App\Application\Actions\Minders\SaveSystemMinder;
use App\Domain\Minders\MinderFrequency;
use App\Exceptions\MindersReadOnlyException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Minders\SystemMinderRequest;
use App\Models\Site;
use App\Models\SystemMinder;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * System minders of the current site (.NET Minders/System, loadSystemMinders, saveSysMinder, deleteSysMinder).
 * .NET only checked that someone was signed in on the save, load and delete calls.
 */
final class SystemMinderController extends Controller
{
    public function index(Request $request): View
    {
        $site = $this->site($request);

        return view('minders.system.index', [
            'site' => $site,
            'zone' => SaveSystemMinder::zone($site),
            'minders' => SystemMinder::query()->where('site', $site->id)->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $site = $this->site($request);

        return view('minders.system.create', ['site' => $site, 'minder' => new SystemMinder(['active' => true, 'minderType' => MinderFrequency::Daily->value]), ...$this->options($site)]);
    }

    public function store(SystemMinderRequest $request, SaveSystemMinder $save): RedirectResponse
    {
        $site = $this->site($request);

        try {
            $minder = $save->handle($site, $request->toData($site));
        } catch (MindersReadOnlyException $e) {
            return back()->withInput()->withErrors(['minders' => $e->getMessage()]);
        }

        return redirect()->route('minders.system.index')->with('status', "Minder “{$minder->name}” was added.");
    }

    public function edit(Request $request, SystemMinder $systemMinder): View
    {
        $site = $this->site($request, $systemMinder);

        return view('minders.system.edit', ['site' => $site, 'minder' => $systemMinder, ...$this->options($site)]);
    }

    public function update(SystemMinderRequest $request, SystemMinder $systemMinder, SaveSystemMinder $save): RedirectResponse
    {
        $site = $this->site($request, $systemMinder);

        try {
            $save->handle($site, $request->toData($site), $systemMinder);
        } catch (MindersReadOnlyException $e) {
            return back()->withInput()->withErrors(['minders' => $e->getMessage()]);
        }

        return redirect()->route('minders.system.index')->with('status', 'Changes saved.');
    }

    public function destroy(Request $request, SystemMinder $systemMinder, DeleteSystemMinder $delete): RedirectResponse
    {
        $this->site($request, $systemMinder);

        try {
            $delete->handle($systemMinder);
        } catch (MindersReadOnlyException $e) {
            return back()->withErrors(['minders' => $e->getMessage()]);
        }

        return redirect()->route('minders.system.index')->with('status', "Minder “{$systemMinder->name}” was deleted.");
    }

    /**
     * Admins only, at their current site; a minder of another site is "not found".
     */
    private function site(Request $request, ?SystemMinder $minder = null): Site
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user->isAdmin(), 403);

        $site = Site::query()->find($user->site) ?? abort(403, 'Your account has no site.');

        abort_if($minder !== null && $minder->site !== $site->id, 404);

        return $site;
    }

    /**
     * @return array<string, mixed>
     */
    private function options(Site $site): array
    {
        return ['zone' => SaveSystemMinder::zone($site), 'frequencies' => MinderFrequency::cases()];
    }
}
