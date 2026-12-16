<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Actions\MultisiteClients\CreateMultisiteClient;
use App\Application\Actions\MultisiteClients\DescribeClientAccess;
use App\Application\Actions\MultisiteClients\UpdateMultisiteClient;
use App\Application\Actions\Users\DeleteUserAccount;
use App\Application\Contracts\ReportingUserProvisioner;
use App\Domain\Users\AccountKind;
use App\Domain\Users\ClientPermission;
use App\Http\Controllers\Controller;
use App\Http\Requests\MultisiteClients\MultisiteClientRequest;
use App\Models\Site;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Client accounts spanning several sites (.NET Admin/MultisiteClientUsers screens).
 */
final class MultisiteClientController extends Controller
{
    /** Pentaho roles offered as client reports (as the .NET form filtered them). */
    private const string REPORT_ROLE_PREFIX = 'PUB - ';

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', [User::class, AccountKind::MultisiteClient]);

        $users = User::query()
            ->multisiteClients()
            ->search($request->string('q')->value())
            ->orderBy('lname')->orderBy('fname')->orderBy('id')
            ->select(['id', 'username', 'fname', 'lname', 'email', 'type', 'multiSite', 'siteList', 'account', 'modified'])
            ->paginate(25)
            ->withQueryString();

        $siteIds = $users->getCollection()->flatMap(static fn(User $user): array => $user->siteAccounts()->siteIds())->unique()->values()->all();

        return view('admin.multisite-clients.index', [
            'users' => $users,
            'sites' => Site::query()->whereKey($siteIds)->get(['id', 'siteNum', 'siteName'])->keyBy('id'),
            'filters' => ['q' => $request->string('q')->value()],
        ]);
    }

    public function show(User $multisiteClient, DescribeClientAccess $describe): View
    {
        Gate::authorize('view', $multisiteClient);

        return view('admin.multisite-clients.show', [
            'user' => $multisiteClient,
            'access' => $describe->handle($multisiteClient),
            'permissions' => ClientPermission::cases(),
        ]);
    }

    public function create(ReportingUserProvisioner $reporting): View
    {
        Gate::authorize('create', [User::class, AccountKind::MultisiteClient]);

        return view('admin.multisite-clients.create', [
            ...$this->formOptions($reporting, []),
            'user' => new User(),
            'access' => null,
        ]);
    }

    public function store(MultisiteClientRequest $request, CreateMultisiteClient $createMultisiteClient): RedirectResponse
    {
        $user = $createMultisiteClient->handle($request->toData());

        return redirect()->route('admin.multisite-clients.show', $user)->with('status', "{$user->fullName()} was added as a multi-site client.");
    }

    public function edit(User $multisiteClient, DescribeClientAccess $describe, ReportingUserProvisioner $reporting): View
    {
        Gate::authorize('update', $multisiteClient);

        return view('admin.multisite-clients.edit', [
            ...$this->formOptions($reporting, $multisiteClient->reportRoles()),
            'user' => $multisiteClient,
            'access' => $describe->handle($multisiteClient),
        ]);
    }

    public function update(MultisiteClientRequest $request, User $multisiteClient, UpdateMultisiteClient $updateMultisiteClient): RedirectResponse
    {
        $updateMultisiteClient->handle($multisiteClient, $request->toData());

        return redirect()->route('admin.multisite-clients.show', $multisiteClient)->with('status', 'Changes saved.');
    }

    public function destroy(User $multisiteClient, DeleteUserAccount $deleteUserAccount): RedirectResponse
    {
        Gate::authorize('delete', $multisiteClient);

        $name = $multisiteClient->fullName();
        $deleteUserAccount->handle($multisiteClient);

        return redirect()->route('admin.multisite-clients.index')->with('status', "{$name} was deleted.");
    }

    /**
     * @param  list<string>  $selectedRoles
     *
     * @return array<string, mixed>
     */
    private function formOptions(ReportingUserProvisioner $reporting, array $selectedRoles): array
    {
        $catalog = array_values(array_filter(
            $reporting->availableRoles(),
            static fn(string $role): bool => str_starts_with($role, self::REPORT_ROLE_PREFIX),
        ));

        return [
            'sites' => Site::query()->orderBy('siteNum')->get(['id', 'siteNum', 'siteName']),
            'permissions' => ClientPermission::cases(),
            'reportRoles' => array_values(array_unique([...$catalog, ...$selectedRoles])),
            'reportCatalogAvailable' => $catalog !== [],
        ];
    }
}
