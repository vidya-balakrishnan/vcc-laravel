<?php

declare(strict_types=1);

namespace App\Http\Controllers\ClientUsers;

use App\Application\Actions\ClientUsers\CreateClientUser;
use App\Application\Actions\ClientUsers\UpdateClientUser;
use App\Application\Actions\MultisiteClients\DescribeClientAccess;
use App\Application\Actions\Users\DeleteUserAccount;
use App\Application\Contracts\ReportingUserProvisioner;
use App\Domain\Users\AccountKind;
use App\Domain\Users\ClientPermission;
use App\Http\Controllers\Controller;
use App\Http\Requests\ClientUsers\ClientUserRequest;
use App\Models\Site;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Client logins at the admin's current site (.NET ClientUsers: Index, Add, Edit, Delete).
 * .NET's Delete removed any non-multisite account of the site, admins included; here only
 * client accounts of the current site can be opened, changed or deleted.
 */
final class ClientUserController extends Controller
{
    /** Pentaho roles offered as client reports (as the .NET form filtered them). */
    private const string REPORT_ROLE_PREFIX = 'PUB - ';

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', [User::class, AccountKind::Client]);

        $site = $this->site($request);
        $users = User::query()
            ->clientUsers()
            ->where('site', $site->id)
            ->search($request->string('q')->value())
            ->orderBy('lname')->orderBy('fname')->orderBy('id')
            ->select(['id', 'username', 'fname', 'lname', 'email', 'type', 'multiSite', 'site', 'siteList', 'account', 'modified'])
            ->paginate(25)
            ->withQueryString();

        return view('client-users.index', [
            'site' => $site,
            'users' => $users,
            'filters' => ['q' => $request->string('q')->value()],
        ]);
    }

    public function show(User $clientUser, DescribeClientAccess $describe): View
    {
        Gate::authorize('view', $clientUser);

        return view('client-users.show', [
            'user' => $clientUser,
            'access' => $describe->handle($clientUser),
            'permissions' => ClientPermission::cases(),
        ]);
    }

    public function create(Request $request, ReportingUserProvisioner $reporting): View
    {
        Gate::authorize('create', [User::class, AccountKind::Client]);

        return view('client-users.create', [
            ...$this->formOptions($request, $reporting, []),
            'user' => new User(),
            'access' => null,
        ]);
    }

    public function store(ClientUserRequest $request, CreateClientUser $createClientUser): RedirectResponse
    {
        $user = $createClientUser->handle($request->toData());

        return redirect()->route('client-users.show', $user)->with('status', "{$user->fullName()} was added as a client user.");
    }

    public function edit(Request $request, User $clientUser, DescribeClientAccess $describe, ReportingUserProvisioner $reporting): View
    {
        Gate::authorize('update', $clientUser);

        return view('client-users.edit', [
            ...$this->formOptions($request, $reporting, $clientUser->reportRoles()),
            'user' => $clientUser,
            'access' => $describe->handle($clientUser),
        ]);
    }

    public function update(ClientUserRequest $request, User $clientUser, UpdateClientUser $updateClientUser): RedirectResponse
    {
        $updateClientUser->handle($clientUser, $request->toData());

        return redirect()->route('client-users.show', $clientUser)->with('status', 'Changes saved.');
    }

    public function destroy(User $clientUser, DeleteUserAccount $deleteUserAccount): RedirectResponse
    {
        Gate::authorize('delete', $clientUser);

        $name = $clientUser->fullName();
        $deleteUserAccount->handle($clientUser);

        return redirect()->route('client-users.index')->with('status', "{$name} was deleted.");
    }

    /**
     * @param  list<string>  $selectedRoles
     *
     * @return array<string, mixed>
     */
    private function formOptions(Request $request, ReportingUserProvisioner $reporting, array $selectedRoles): array
    {
        $catalog = array_values(array_filter(
            $reporting->availableRoles(),
            static fn(string $role): bool => str_starts_with($role, self::REPORT_ROLE_PREFIX),
        ));

        return [
            'site' => $this->site($request),
            'permissions' => ClientPermission::cases(),
            'reportRoles' => array_values(array_unique([...$catalog, ...$selectedRoles])),
            'reportCatalogAvailable' => $catalog !== [],
        ];
    }

    private function site(Request $request): Site
    {
        /** @var User $user */
        $user = $request->user();

        return Site::query()->find($user->site) ?? abort(403, 'Your account has no site.');
    }
}
