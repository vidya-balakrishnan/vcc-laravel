<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\SiteAccountDirectory;
use App\Application\DTOs\ClientAccount;
use App\Domain\Users\AccountKind;
use App\Exceptions\SiteDirectoryUnavailableException;
use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Client accounts of a site, for the multi-site client form (.NET GetSiteAccounts).
 */
final class SiteAccountController extends Controller
{
    public function __invoke(Site $site, SiteAccountDirectory $directory): JsonResponse
    {
        Gate::authorize('viewAny', [User::class, AccountKind::MultisiteClient]);

        try {
            $accounts = $directory->accounts($site);
        } catch (SiteDirectoryUnavailableException) {
            return response()->json(['message' => "Accounts for {$site->label()} can't be loaded right now."], 503);
        }

        return response()->json(['accounts' => array_map(static fn(ClientAccount $account): array => [
            'number' => $account->number,
            'name' => $account->name,
            'label' => $account->label(),
        ], $accounts)]);
    }
}
