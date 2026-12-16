<?php

declare(strict_types=1);

namespace App\Http\Controllers\OnCall;

use App\Application\Actions\OnCall\DeleteCallList;
use App\Application\Actions\OnCall\SaveCallList;
use App\Application\DTOs\OnCall\Employee;
use App\Http\Requests\OnCall\CallListRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * On-call lists of a DID (.NET newList, saveList, deleteList).
 */
final class CallListController extends OnCallBaseController
{
    public function create(Request $request): View
    {
        $scope = $this->scope($request);
        $did = $this->did($scope, $request->integer('did'));

        return view('on-call.lists.create', ['did' => $did, 'employees' => $this->directory->employees($scope->site, $did->id)]);
    }

    public function store(CallListRequest $request, SaveCallList $save): RedirectResponse
    {
        $scope = $this->scope($request);
        $did = $this->did($scope, $request->integer('did'));
        $schedule = $request->scheduleFor(array_map(static fn(Employee $e): int => $e->id, $this->directory->employees($scope->site, $did->id)));

        return $this->changed(fn(): int => $save->handle($scope->site, $did, null, $request->title(), $schedule), self::pageUrl($did, 'lists'), 'On-call list added.');
    }

    public function edit(Request $request, int $list): View
    {
        [$found, $did] = $this->callList($this->scope($request), $list);

        return view('on-call.lists.edit', ['did' => $did, 'list' => $found]);
    }

    public function update(CallListRequest $request, int $list, SaveCallList $save): RedirectResponse
    {
        $scope = $this->scope($request);
        [$found, $did] = $this->callList($scope, $list);

        return $this->changed(fn(): int => $save->handle($scope->site, $did, $found, $request->title()), self::pageUrl($did, 'lists'), 'List renamed.');
    }

    public function destroy(Request $request, int $list, DeleteCallList $delete): RedirectResponse
    {
        $scope = $this->scope($request);
        [$found, $did] = $this->callList($scope, $list);

        return $this->changed(fn() => $delete->handle($scope->site, $found), self::pageUrl($did, 'lists'), "“{$found->title}” was deleted.");
    }
}
