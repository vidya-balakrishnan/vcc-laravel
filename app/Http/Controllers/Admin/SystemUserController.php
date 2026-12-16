<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Actions\SystemUsers\CreateSystemUser;
use App\Application\Actions\SystemUsers\UpdateSystemUser;
use App\Application\Actions\Users\DeleteUserAccount;
use App\Domain\Users\AccountKind;
use App\Domain\Users\SystemPermission;
use App\Http\Controllers\Controller;
use App\Http\Requests\SystemUsers\SystemUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * System User management (System Admin accounts), migrated from the .NET Admin/SystemAdmins screens.
 */
final class SystemUserController extends Controller
{
    private const array SORTABLE = ['name' => 'lname', 'username' => 'username', 'email' => 'email', 'modified' => 'modified'];

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', [User::class, AccountKind::SystemAdmin]);

        $sort = array_key_exists($request->string('sort')->value(), self::SORTABLE) ? $request->string('sort')->value() : 'name';
        $direction = $request->string('direction')->value() === 'desc' ? 'desc' : 'asc';
        $auth = $request->string('auth')->value();

        $users = User::query()
            ->manageableSystemAdmins()
            ->search($request->string('q')->value())
            ->when($auth === 'ldap', static fn($query) => $query->where('LDAP', true))
            ->when($auth === 'local', static fn($query) => $query->where(static fn($q) => $q->where('LDAP', false)->orWhereNull('LDAP')))
            ->orderBy(self::SORTABLE[$sort], $direction)
            ->orderBy('fname')
            ->orderBy('id')
            ->select(['id', 'username', 'fname', 'lname', 'email', 'type', 'LDAP', 'siteAdmins', 'sites', 'systemAdmins', 'manuals', 'modified'])
            ->paginate(25)
            ->withQueryString();

        return view('admin.system-users.index', [
            'users' => $users,
            'filters' => ['q' => $request->string('q')->value(), 'auth' => $auth, 'sort' => $sort, 'direction' => $direction],
            'permissions' => SystemPermission::cases(),
        ]);
    }

    public function show(User $systemUser): View
    {
        Gate::authorize('view', $systemUser);

        $systemUser->load('homeSite:id,siteNum,siteName');

        return view('admin.system-users.show', ['user' => $systemUser, 'permissions' => SystemPermission::cases()]);
    }

    public function create(): View
    {
        Gate::authorize('create', [User::class, AccountKind::SystemAdmin]);

        return view('admin.system-users.create', ['user' => new User(['LDAP' => false]), 'permissions' => SystemPermission::cases()]);
    }

    public function store(SystemUserRequest $request, CreateSystemUser $createSystemUser): RedirectResponse
    {
        $user = $createSystemUser->handle($request->toData());

        return redirect()->route('admin.system-users.show', $user)
            ->with('status', "{$user->fullName()} was added as a System Admin.");
    }

    public function edit(User $systemUser): View
    {
        Gate::authorize('update', $systemUser);

        return view('admin.system-users.edit', ['user' => $systemUser, 'permissions' => SystemPermission::cases()]);
    }

    public function update(SystemUserRequest $request, User $systemUser, UpdateSystemUser $updateSystemUser): RedirectResponse
    {
        $updateSystemUser->handle($systemUser, $request->toData());

        return redirect()->route('admin.system-users.show', $systemUser)->with('status', 'Changes saved.');
    }

    public function destroy(User $systemUser, DeleteUserAccount $deleteUserAccount): RedirectResponse
    {
        Gate::authorize('delete', $systemUser);

        $name = $systemUser->fullName();
        $deleteUserAccount->handle($systemUser);

        return redirect()->route('admin.system-users.index')->with('status', "{$name} was deleted.");
    }
}
