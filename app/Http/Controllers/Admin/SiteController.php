<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Actions\Sites\DeleteSite;
use App\Application\Actions\Sites\SaveSite;
use App\Exceptions\SiteInUseException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sites\DeleteSiteRequest;
use App\Http\Requests\Sites\SiteRequest;
use App\Models\Site;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Manage Sites (.NET Admin/Sites, AddSite, EditSite, DeleteSite).
 */
final class SiteController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Site::class);

        $sites = Site::query()
            ->search($request->string('q')->value())
            ->withUserCounts()
            ->orderBy('siteNum')
            ->get(['id', 'siteNum', 'siteName', 'status', 'isMotion', 'xcallyServer', 'oaServer', 'tz']);

        return view('admin.sites.index', ['sites' => $sites, 'filters' => ['q' => $request->string('q')->value()]]);
    }

    public function show(Site $site): View
    {
        Gate::authorize('view', $site);

        return view('admin.sites.show', ['site' => $site->loadCount([
            'users as site_admins_count' => static fn(Builder $q) => $q->where('type', 2),
            'users as clients_count' => static fn(Builder $q) => $q->where('type', 1),
        ])]);
    }

    public function create(): View
    {
        Gate::authorize('create', Site::class);

        return view('admin.sites.create', ['site' => new Site(['isMotion' => false])]);
    }

    public function store(SiteRequest $request, SaveSite $saveSite): RedirectResponse
    {
        $site = $saveSite->handle($request->toData());

        return redirect()->route('admin.sites.show', $site)->with('status', "Site {$site->label()} was added.");
    }

    public function edit(Site $site): View
    {
        Gate::authorize('update', $site);

        return view('admin.sites.edit', ['site' => $site]);
    }

    public function update(SiteRequest $request, Site $site, SaveSite $saveSite): RedirectResponse
    {
        $saveSite->handle($request->toData(), $site);

        return redirect()->route('admin.sites.show', $site)->with('status', 'Changes saved.');
    }

    public function destroy(DeleteSiteRequest $request, Site $site, DeleteSite $deleteSite): RedirectResponse
    {
        try {
            $deleteSite->handle($site);
        } catch (SiteInUseException $e) {
            return back()->withErrors(['site' => $e->getMessage()]);
        }

        return redirect()->route('admin.sites.index')->with('status', "Site {$site->label()} was deleted.");
    }
}
