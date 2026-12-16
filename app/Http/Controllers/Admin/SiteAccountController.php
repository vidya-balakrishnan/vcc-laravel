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
use Illuminate\Http\Request;

/**
 * Client accounts of a site, for the client forms (.NET GetSiteAccounts). Multisite Client
 * managers may look at any site; Site Admins only at their current site.
 */
final class SiteAccountController extends Controller
{
    public function __invoke(Request $request, Site $site, SiteAccountDirectory $directory): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        abort_unless(
            $actor->can('viewAny', [User::class, AccountKind::MultisiteClient])
            || ($actor->can('viewAny', [User::class, AccountKind::Client]) && $site->id === $actor->site),
            403,
        );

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
