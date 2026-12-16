<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Actions\MultisiteClients\ListCallTypes;
use App\Domain\Users\AccountKind;
use App\Domain\Users\SiteAccount;
use App\Domain\Users\SiteAccountList;
use App\Exceptions\SiteDirectoryUnavailableException;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Call types of the chosen site accounts, for the dispatch section of the form.
 */
final class MultisiteCallTypeController extends Controller
{
    public function __invoke(Request $request, ListCallTypes $listCallTypes): JsonResponse
    {
        Gate::authorize('viewAny', [User::class, AccountKind::MultisiteClient]);

        $request->validate([
            'pairs' => ['array', 'max:200'],
            'pairs.*.site' => ['required', 'integer'],
            'pairs.*.account' => ['required', 'string', 'max:50'],
        ]);

        $pairs = [];

        foreach ($request->array('pairs') as $pair) {
            if (is_array($pair) && is_numeric($pair['site'] ?? null) && is_string($pair['account'] ?? null)) {
                $pairs[] = new SiteAccount((int) $pair['site'], $pair['account']);
            }
        }

        try {
            return response()->json(['callTypes' => $listCallTypes->handle(new SiteAccountList($pairs))]);
        } catch (SiteDirectoryUnavailableException) {
            return response()->json(['message' => "Call types can't be loaded right now."], 503);
        }
    }
}
