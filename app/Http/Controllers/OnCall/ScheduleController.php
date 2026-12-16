<?php

declare(strict_types=1);

namespace App\Http\Controllers\OnCall;

use App\Application\Actions\OnCall\DeleteSchedule;
use App\Application\Actions\OnCall\SaveSchedule;
use App\Application\DTOs\Minders\MinderDid;
use App\Application\DTOs\OnCall\CallList;
use App\Application\DTOs\OnCall\Employee;
use App\Application\DTOs\OnCall\OnCallScope;
use App\Application\DTOs\OnCall\Schedule;
use App\Http\Requests\OnCall\ScheduleRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Time-sensitive schedules of an on-call list (.NET newSchedule, editSchedule, saveList, deleteSchedule).
 */
final class ScheduleController extends OnCallBaseController
{
    public function create(Request $request, int $list): View
    {
        $scope = $this->scope($request);
        [$found, $did] = $this->callList($scope, $list);

        return $this->form($scope, $found, $did, null);
    }

    public function store(ScheduleRequest $request, int $list, SaveSchedule $save): RedirectResponse
    {
        $scope = $this->scope($request);
        [$found, $did] = $this->callList($scope, $list);
        $data = $request->scheduleFor($this->employeeIds($scope, $did));

        return $this->changed(fn(): int => $save->handle($scope->site, $found, null, $data), self::pageUrl($did, 'lists'), 'Schedule added.');
    }

    public function edit(Request $request, int $list, int $schedule): View
    {
        $scope = $this->scope($request);
        [$found, $did] = $this->callList($scope, $list);

        return $this->form($scope, $found, $did, self::scheduleOf($found, $schedule));
    }

    public function update(ScheduleRequest $request, int $list, int $schedule, SaveSchedule $save): RedirectResponse
    {
        $scope = $this->scope($request);
        [$found, $did] = $this->callList($scope, $list);
        $current = self::scheduleOf($found, $schedule);
        $data = $request->scheduleFor($this->employeeIds($scope, $did));

        return $this->changed(fn(): int => $save->handle($scope->site, $found, $current, $data), self::pageUrl($did, 'lists'), 'Schedule saved.');
    }

    public function destroy(Request $request, int $list, int $schedule, DeleteSchedule $delete): RedirectResponse
    {
        $scope = $this->scope($request);
        [$found, $did] = $this->callList($scope, $list);
        $current = self::scheduleOf($found, $schedule);

        return $this->changed(fn() => $delete->handle($scope->site, $current), self::pageUrl($did, 'lists'), 'Schedule deleted.');
    }

    private function form(OnCallScope $scope, CallList $list, MinderDid $did, ?Schedule $schedule): View
    {
        return view($schedule === null ? 'on-call.schedules.create' : 'on-call.schedules.edit', [
            'did' => $did,
            'list' => $list,
            'schedule' => $schedule,
            'employees' => $this->directory->employees($scope->site, $did->id),
        ]);
    }

    /**
     * @return list<int>
     */
    private function employeeIds(OnCallScope $scope, MinderDid $did): array
    {
        return array_map(static fn(Employee $e): int => $e->id, $this->directory->employees($scope->site, $did->id));
    }

    private static function scheduleOf(CallList $list, int $id): Schedule
    {
        foreach ($list->schedules as $schedule) {
            if ($schedule->id === $id) {
                return $schedule;
            }
        }

        abort(404);
    }
}
