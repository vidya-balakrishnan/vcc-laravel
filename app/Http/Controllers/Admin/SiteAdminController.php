<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Actions\SiteAdmins\CreateSiteAdmin;
use App\Application\Actions\SiteAdmins\UpdateSiteAdmin;
use App\Application\Actions\Users\DeleteUserAccount;
use App\Domain\Users\AccountKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\SiteAdmins\SiteAdminRequest;
use App\Models\Site;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Site Admin accounts (users.type = 2), migrated from the .NET Admin/SiteAdmins screens.
 */
final class SiteAdminController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', [User::class, AccountKind::SiteAdmin]);

        $siteId = $request->integer('site') ?: null;

        $users = User::query()
            ->siteAdmins()
            ->search($request->string('q')->value())
            ->when($siteId !== null, static fn($query) => $query->where('site', $siteId))
            ->with('homeSite:id,siteNum,siteName')
            ->orderBy('lname')->orderBy('fname')->orderBy('id')
            ->select(['id', 'username', 'fname', 'lname', 'email', 'type', 'site', 'LDAP', 'modified'])
            ->paginate(25)
            ->withQueryString();

        return view('admin.site-admins.index', [
            'users' => $users,
            'sites' => $this->sites(),
            'filters' => ['q' => $request->string('q')->value(), 'site' => $siteId],
        ]);
    }

    public function show(User $siteAdmin): View
    {
        Gate::authorize('view', $siteAdmin);

        return view('admin.site-admins.show', ['user' => $siteAdmin->load('homeSite:id,siteNum,siteName')]);
    }

    public function create(): View
    {
        Gate::authorize('create', [User::class, AccountKind::SiteAdmin]);

        return view('admin.site-admins.create', ['user' => new User(['LDAP' => false]), 'sites' => $this->sites()]);
    }

    public function store(SiteAdminRequest $request, CreateSiteAdmin $createSiteAdmin): RedirectResponse
    {
        $user = $createSiteAdmin->handle($request->toData());

        return redirect()->route('admin.site-admins.show', $user)->with('status', "{$user->fullName()} was added as a Site Admin.");
    }

    public function edit(User $siteAdmin): View
    {
        Gate::authorize('update', $siteAdmin);

        return view('admin.site-admins.edit', ['user' => $siteAdmin, 'sites' => $this->sites()]);
    }

    public function update(SiteAdminRequest $request, User $siteAdmin, UpdateSiteAdmin $updateSiteAdmin): RedirectResponse
    {
        $updateSiteAdmin->handle($siteAdmin, $request->toData());

        return redirect()->route('admin.site-admins.show', $siteAdmin)->with('status', 'Changes saved.');
    }

    public function destroy(User $siteAdmin, DeleteUserAccount $deleteUserAccount): RedirectResponse
    {
        Gate::authorize('delete', $siteAdmin);

        $name = $siteAdmin->fullName();
        $deleteUserAccount->handle($siteAdmin);

        return redirect()->route('admin.site-admins.index')->with('status', "{$name} was deleted.");
    }

    /**
     * @return Collection<int, Site>
     */
    private function sites(): Collection
    {
        return Site::query()->orderBy('siteNum')->get(['id', 'siteNum', 'siteName']);
    }
}
