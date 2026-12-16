<?php

declare(strict_types=1);

namespace App\Application\Contracts;

use App\Application\DTOs\Minders\MinderAccount;
use App\Application\DTOs\Minders\MinderDid;
use App\Application\DTOs\OnCall\CallList;
use App\Application\DTOs\OnCall\Employee;
use App\Application\DTOs\OnCall\EmployeeContact;
use App\Application\DTOs\OnCall\EmployeeData;
use App\Application\DTOs\OnCall\Schedule;
use App\Application\DTOs\OnCall\ScheduleData;
use App\Application\DTOs\OnCall\SmsCarrier;
use App\Exceptions\SiteDirectoryUnavailableException;
use App\Models\Site;

/**
 * Employees, contacts and on-call lists of DIDs on a site's OpenAnswer server.
 *
 * Reads skip deleted rows; deletes of employees, lists and schedules are soft deletes, as in OpenAnswer.
 *
 * @throws SiteDirectoryUnavailableException from every method when that server can't be used
 */
interface OnCallDirectory
{
    /**
     * Active accounts; with $numbers, only those account numbers.
     *
     * @param  list<string>|null  $numbers
     *
     * @return list<MinderAccount>
     */
    public function accounts(Site $site, ?array $numbers = null): array;

    /**
     * @return list<MinderDid>
     */
    public function dids(Site $site, int $accountId): array;

    public function did(Site $site, int $didId): ?MinderDid;

    /**
     * @return list<Employee> without contacts, by sort then name
     */
    public function employees(Site $site, int $didId): array;

    public function employee(Site $site, int $id): ?Employee;

    /**
     * @return list<SmsCarrier>
     */
    public function carriers(Site $site): array;

    /**
     * @return list<CallList> with their schedules
     */
    public function callLists(Site $site, int $didId): array;

    public function callList(Site $site, int $id): ?CallList;

    public function schedule(Site $site, int $id): ?Schedule;

    /**
     * Runs $work in one transaction on the site's OpenAnswer server.
     *
     * @template T
     *
     * @param  callable(): T  $work
     *
     * @return T
     */
    public function transaction(Site $site, callable $work): mixed;

    public function createEmployee(Site $site, MinderDid $did, EmployeeData $data): int;

    public function updateEmployee(Site $site, int $id, EmployeeData $data): void;

    public function deleteEmployee(Site $site, int $id): void;

    /**
     * Adds contacts whose id is 0 and updates the others; contacts of the employee not given are removed.
     *
     * @param  list<EmployeeContact>  $contacts
     */
    public function syncContacts(Site $site, MinderDid $did, int $employeeId, array $contacts): void;

    /**
     * Adds a row to the account's change history (ccact_accounts_edits).
     */
    public function logEmployeeChange(Site $site, MinderDid $did, int $employeeId, string $changeType, string $description, string $changedBy): void;

    public function createCallList(Site $site, MinderDid $did, string $title): int;

    public function renameCallList(Site $site, int $id, string $title): void;

    public function deleteCallList(Site $site, int $id): void;

    public function createSchedule(Site $site, CallList $list, ScheduleData $data): int;

    public function updateSchedule(Site $site, int $id, ScheduleData $data): void;

    public function deleteSchedule(Site $site, int $id): void;
}
