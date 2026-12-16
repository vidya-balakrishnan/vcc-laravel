<?php

declare(strict_types=1);

namespace App\Http\Controllers\OnCall;

use App\Exceptions\SiteDirectoryUnavailableException;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * On-Call home (.NET OnCall/Index, loadDIDs, loadEmployees, loadOnCallLists): pick an account
 * and DID, then manage its employees or on-call lists.
 */
final class OnCallController extends OnCallBaseController
{
    public function index(Request $request): View
    {
        $scope = $this->scope($request);
        $accounts = $scope->accounts;
        $accountId = count($accounts) === 1 ? $accounts[0]->id : $request->integer('account');
        $account = $scope->account($accountId);
        $tab = $request->query('tab') === 'lists' ? 'lists' : 'employees';
        [$dids, $did, $employees, $lists, $error] = [[], null, [], [], null];

        try {
            if ($account !== null) {
                $dids = $this->directory->dids($scope->site, $account->id);
                $did = $request->integer('did') > 0 ? $this->directory->did($scope->site, $request->integer('did')) : null;
                $did = $did !== null && $did->account->id === $account->id ? $did : null;
            }

            if ($did !== null) {
                $employees = $this->directory->employees($scope->site, $did->id);
                $lists = $tab === 'lists' ? $this->directory->callLists($scope->site, $did->id) : [];
            }
        } catch (SiteDirectoryUnavailableException) {
            $error = 'The OpenAnswer server for this site could not be reached. Please try again in a few minutes.';
        }

        $names = [];

        foreach ($employees as $employee) {
            $names[$employee->id] = $employee->name;
        }

        return view('on-call.index', [
            'site' => $scope->site,
            'accounts' => $accounts,
            'account' => $account,
            'dids' => $dids,
            'did' => $did,
            'tab' => $tab,
            'employees' => $employees,
            'employeeNames' => $names,
            'lists' => $lists,
            'error' => $error,
        ]);
    }
}
