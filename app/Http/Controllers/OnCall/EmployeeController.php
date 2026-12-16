<?php

declare(strict_types=1);

namespace App\Http\Controllers\OnCall;

use App\Application\Actions\OnCall\DeleteEmployee;
use App\Application\Actions\OnCall\SaveEmployee;
use App\Application\DTOs\Minders\MinderDid;
use App\Application\DTOs\OnCall\Employee;
use App\Application\DTOs\OnCall\OnCallScope;
use App\Application\DTOs\OnCall\SmsCarrier;
use App\Http\Requests\OnCall\EmployeeRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Employees of a DID and their contacts (.NET newEmployee, loadEmployee, saveEmployee, deleteEmployee).
 */
final class EmployeeController extends OnCallBaseController
{
    public function create(Request $request): View
    {
        $scope = $this->scope($request);

        return $this->form($scope, $this->did($scope, $request->integer('did')), null);
    }

    public function store(EmployeeRequest $request, SaveEmployee $save): RedirectResponse
    {
        $scope = $this->scope($request);
        $did = $this->did($scope, $request->integer('did'));
        $data = $request->employeeFor($this->carrierIds($scope));

        return $this->changed(fn(): int => $save->handle($scope->site, $did, null, $data, self::user($request)), self::pageUrl($did), 'Employee added.');
    }

    public function edit(Request $request, int $employee): View
    {
        $scope = $this->scope($request);
        [$found, $did] = $this->owned($scope, $employee);

        return $this->form($scope, $did, $found);
    }

    public function update(EmployeeRequest $request, int $employee, SaveEmployee $save): RedirectResponse
    {
        $scope = $this->scope($request);
        [$found, $did] = $this->owned($scope, $employee);
        $data = $request->employeeFor($this->carrierIds($scope));

        return $this->changed(fn(): int => $save->handle($scope->site, $did, $found, $data, self::user($request)), self::pageUrl($did), 'Changes saved.');
    }

    public function destroy(Request $request, int $employee, DeleteEmployee $delete): RedirectResponse
    {
        $scope = $this->scope($request);
        [$found, $did] = $this->owned($scope, $employee);

        return $this->changed(fn() => $delete->handle($scope->site, $did, $found, self::user($request)), self::pageUrl($did), "{$found->name} was removed.");
    }

    private function form(OnCallScope $scope, MinderDid $did, ?Employee $employee): View
    {
        $carriers = $this->directory->carriers($scope->site);

        return view($employee === null ? 'on-call.employees.create' : 'on-call.employees.edit', [
            'did' => $did,
            'employee' => $employee,
            'carriers' => $carriers,
            'defaultCarrier' => self::defaultCarrier($scope, $carriers),
        ]);
    }

    /**
     * @return array{0: Employee, 1: MinderDid}
     */
    private function owned(OnCallScope $scope, int $id): array
    {
        $employee = $this->directory->employee($scope->site, $id) ?? abort(404);
        $did = $this->did($scope, $employee->didId);

        abort_unless($did->account->id === $employee->accountId, 404);

        return [$employee, $did];
    }

    /**
     * @return list<int>
     */
    private function carrierIds(OnCallScope $scope): array
    {
        return array_map(static fn(SmsCarrier $carrier): int => $carrier->id, $this->directory->carriers($scope->site));
    }

    /**
     * The carrier named after the site ("{site} SMS" or "{site}"), else the site's default carrier;
     * carrier ids differ between OpenAnswer databases (.NET newEmployee).
     *
     * @param  list<SmsCarrier>  $carriers
     */
    private static function defaultCarrier(OnCallScope $scope, array $carriers): ?int
    {
        $name = strtolower(trim((string) $scope->site->siteName));

        foreach (["{$name} sms", $name] as $wanted) {
            foreach ($carriers as $carrier) {
                if ($name !== '' && strtolower($carrier->name) === $wanted) {
                    return $carrier->id;
                }
            }
        }

        $default = $scope->site->getAttributes()['defaultSmsCarrier'] ?? null;

        return is_numeric($default) ? (int) $default : null;
    }

    private static function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
