<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\OnCallDirectory;
use App\Application\DTOs\Minders\MinderAccount;
use App\Application\DTOs\Minders\MinderDid;
use App\Application\DTOs\OnCall\CallList;
use App\Application\DTOs\OnCall\Employee;
use App\Application\DTOs\OnCall\EmployeeContact;
use App\Application\DTOs\OnCall\EmployeeData;
use App\Application\DTOs\OnCall\Schedule;
use App\Application\DTOs\OnCall\ScheduleData;
use App\Application\DTOs\OnCall\SmsCarrier;
use App\Domain\OnCall\DayRange;
use App\Domain\OnCall\Gender;
use App\Domain\OnCall\ScheduleType;
use App\Domain\OnCall\Weekday;
use App\Exceptions\SiteDirectoryUnavailableException;
use App\Models\Site;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Psr\Log\LoggerInterface;
use stdClass;
use Throwable;

/**
 * On-call data on the site's OpenAnswer server (.NET OnCallController with the OA model).
 * Column values on insert follow what .NET wrote, so OpenAnswer sees the same rows.
 */
final readonly class OpenAnswerOnCall implements OnCallDirectory
{
    /** .NET left this NOT NULL column unset on new schedules, so Entity Framework sent DateTime.MinValue. */
    private const string UNSET_DATETIME = '0001-01-01 00:00:00';

    public function __construct(
        private OpenAnswerDatabase $openAnswer,
        private LoggerInterface $logger,
    ) {}

    public function accounts(Site $site, ?array $numbers = null): array
    {
        if ($numbers === []) {
            return [];
        }

        return $this->run($site, fn(ConnectionInterface $db): array => array_map(
            self::account(...),
            self::rows($db->table('ccact_accounts')->where('deleted', 0)
                ->when($numbers !== null, static fn(Builder $q) => $q->whereIn('account_num', $numbers ?? []))
                ->orderBy('account_name')->get(['id', 'account_num', 'account_name'])->all()),
        ));
    }

    public function dids(Site $site, int $accountId): array
    {
        return $this->run($site, function (ConnectionInterface $db) use ($accountId): array {
            $account = $db->table('ccact_accounts')->where('id', $accountId)->first(['id', 'account_num', 'account_name']);

            if (! $account instanceof stdClass) {
                return [];
            }

            $rows = $db->table('ccact_did_numbers as d')
                ->join('ccact_did_numbers_entries as dn', 'dn.did_id', '=', 'd.id')
                ->where('d.account_id', $accountId)->where('d.status', 1)->where('d.deleted', 0)
                ->orderBy('d.company')->orderBy('dn.id')
                ->get(['d.id', 'd.company', 'dn.number'])->all();

            $dids = [];

            foreach (self::rows($rows) as $row) {
                $dids[self::int($row->id) . ':' . self::text($row->number)] ??= new MinderDid(self::int($row->id), self::text($row->company), self::text($row->number), self::account($account));
            }

            return array_values($dids);
        });
    }

    public function did(Site $site, int $didId): ?MinderDid
    {
        return $this->run($site, function (ConnectionInterface $db) use ($didId): ?MinderDid {
            $row = $db->table('ccact_did_numbers as d')
                ->join('ccact_accounts as a', 'a.id', '=', 'd.account_id')
                ->where('d.id', $didId)->where('d.deleted', 0)
                ->first(['d.id', 'd.company', 'a.id as account_id', 'a.account_num', 'a.account_name']);

            if (! $row instanceof stdClass) {
                return null;
            }

            $number = self::text($db->table('ccact_did_numbers_entries')->where('did_id', $didId)->orderBy('id')->value('number'));

            return new MinderDid(self::int($row->id), self::text($row->company), $number, new MinderAccount(self::int($row->account_id), self::text($row->account_num), self::text($row->account_name)));
        });
    }

    public function employees(Site $site, int $didId): array
    {
        return $this->run($site, fn(ConnectionInterface $db): array => array_map(
            static fn(stdClass $row): Employee => self::employeeFrom($row),
            self::rows(self::notDeleted($db->table('ccact_employees'))->where('did_id', $didId)->orderBy('sort')->orderBy('name')->get()->all()),
        ));
    }

    public function employee(Site $site, int $id): ?Employee
    {
        return $this->run($site, function (ConnectionInterface $db) use ($id): ?Employee {
            $row = self::notDeleted($db->table('ccact_employees'))->where('id', $id)->first();

            if (! $row instanceof stdClass) {
                return null;
            }

            $contacts = array_map(static fn(stdClass $c): EmployeeContact => new EmployeeContact(
                self::int($c->id),
                self::int($c->contact_type),
                self::text($c->label),
                self::text($c->contact),
                self::text($c->ext),
                $c->carrier_id === null ? null : self::int($c->carrier_id),
                self::int($c->sort),
            ), self::rows($db->table('ccact_employees_contacts')->where('employee_id', $id)->orderBy('sort')->orderBy('id')->get()->all()));

            return self::employeeFrom($row, $contacts);
        });
    }

    public function carriers(Site $site): array
    {
        return $this->run($site, fn(ConnectionInterface $db): array => array_map(
            static fn(stdClass $row): SmsCarrier => new SmsCarrier(self::int($row->id), self::text($row->name), self::text($row->addr)),
            self::rows($db->table('ccact_sms_carriers')->orderBy('name')->get(['id', 'name', 'addr'])->all()),
        ));
    }

    public function callLists(Site $site, int $didId): array
    {
        return $this->run($site, function (ConnectionInterface $db) use ($didId): array {
            $schedules = array_map(self::scheduleFrom(...), self::rows($this->schedules($db)->where('did_id', $didId)->get()->all()));

            return array_map(static fn(stdClass $row): CallList => self::listFrom($row, $schedules), self::rows(
                $this->lists($db)->where('did_id', $didId)->orderBy('title')->orderBy('id')->get()->all(),
            ));
        });
    }

    public function callList(Site $site, int $id): ?CallList
    {
        return $this->run($site, function (ConnectionInterface $db) use ($id): ?CallList {
            $row = $this->lists($db)->where('id', $id)->first();

            return $row instanceof stdClass
                ? self::listFrom($row, array_map(self::scheduleFrom(...), self::rows($this->schedules($db)->where('call_list_id', $id)->get()->all())))
                : null;
        });
    }

    public function schedule(Site $site, int $id): ?Schedule
    {
        return $this->run($site, function (ConnectionInterface $db) use ($id): ?Schedule {
            $row = $this->schedules($db)->where('id', $id)->first();

            return $row instanceof stdClass ? self::scheduleFrom($row) : null;
        });
    }

    public function transaction(Site $site, callable $work): mixed
    {
        return $this->run($site, static fn(ConnectionInterface $db): mixed => $db->transaction(static fn(): mixed => $work()));
    }

    public function createEmployee(Site $site, MinderDid $did, EmployeeData $data): int
    {
        return $this->run($site, static fn(ConnectionInterface $db): int => (int) $db->table('ccact_employees')->insertGetId([
            'account_id' => $did->account->id,
            'did_id' => $did->id,
            'hide_hold' => 0,
            'hide_unsure' => 0,
            'deleted' => 0,
            'legacy' => 0,
            ...self::employeeValues($data),
        ]));
    }

    public function updateEmployee(Site $site, int $id, EmployeeData $data): void
    {
        $this->run($site, static fn(ConnectionInterface $db): int => $db->table('ccact_employees')->where('id', $id)->update(self::employeeValues($data)));
    }

    public function deleteEmployee(Site $site, int $id): void
    {
        $this->run($site, static fn(ConnectionInterface $db): int => $db->table('ccact_employees')->where('id', $id)->update(['deleted' => 1, 'deleted_ts' => self::now()]));
    }

    public function syncContacts(Site $site, MinderDid $did, int $employeeId, array $contacts): void
    {
        $this->run($site, function (ConnectionInterface $db) use ($did, $employeeId, $contacts): void {
            $table = static fn(): Builder => $db->table('ccact_employees_contacts');
            $kept = array_values(array_filter(array_map(static fn(EmployeeContact $c): int => $c->id, $contacts)));

            $table()->where('employee_id', $employeeId)->when($kept !== [], static fn(Builder $q) => $q->whereNotIn('id', $kept))->delete();

            foreach ($contacts as $contact) {
                $values = [
                    'contact' => $contact->contact,
                    'contact_type' => $contact->type,
                    'label' => $contact->label,
                    'ext' => $contact->ext !== '' ? $contact->ext : null,
                    'carrier_id' => $contact->carrierId,
                    'sort' => $contact->sort,
                ];

                if ($contact->id === 0) {
                    $table()->insert([...$values, 'account_id' => 0, 'did_id' => $did->id, 'employee_id' => $employeeId, 'primary' => 0, 'visible' => 1, 'flag' => 0, 'legacy' => 0]);
                } else {
                    $table()->where('id', $contact->id)->where('employee_id', $employeeId)->update($values);
                }
            }
        });
    }

    public function logEmployeeChange(Site $site, MinderDid $did, int $employeeId, string $changeType, string $description, string $changedBy): void
    {
        $this->run($site, static fn(ConnectionInterface $db): bool => $db->table('ccact_accounts_edits')->insert([
            'account_id' => $did->account->id,
            'did_id' => $did->id,
            'employee_id' => $employeeId,
            'messages_summary_id' => 0,
            'created' => self::now(),
            'user_id' => 0,
            'user_username' => mb_substr($changedBy, 0, 32),
            'description' => $description,
            'change_type' => $changeType,
            'section' => 'employee',
        ]));
    }

    public function createCallList(Site $site, MinderDid $did, string $title): int
    {
        return $this->run($site, static fn(ConnectionInterface $db): int => (int) $db->table('ccact_call_lists')->insertGetId([
            'account_id' => $did->account->id,
            'did_id' => $did->id,
            'title' => $title,
            'hide_from_operator' => 0,
            'deleted' => 0,
            'inactive' => 0,
            'legacy' => null,
            'created' => self::now(),
            'updated' => self::now(),
        ]));
    }

    public function renameCallList(Site $site, int $id, string $title): void
    {
        $this->run($site, static fn(ConnectionInterface $db): int => $db->table('ccact_call_lists')->where('id', $id)->update(['title' => $title, 'updated' => self::now()]));
    }

    public function deleteCallList(Site $site, int $id): void
    {
        $this->run($site, static fn(ConnectionInterface $db): int => $db->table('ccact_call_lists')->where('id', $id)->update(['deleted' => 1, 'deleted_ts' => self::now()]));
    }

    public function createSchedule(Site $site, CallList $list, ScheduleData $data): int
    {
        return $this->run($site, static fn(ConnectionInterface $db): int => (int) $db->table('ccact_call_lists_schedules')->insertGetId([
            'did_id' => $list->didId,
            'call_list_id' => $list->id,
            'notes' => null,
            'instructions' => null,
            'active' => 1,
            'effective_date' => null,
            'deleted' => 0,
            'deleted_ts' => self::UNSET_DATETIME,
            'legacy' => 0,
            'legacy_list' => null,
            'created' => now()->getTimestamp(),
            ...self::scheduleValues($data),
        ]));
    }

    public function updateSchedule(Site $site, int $id, ScheduleData $data): void
    {
        $this->run($site, static fn(ConnectionInterface $db): int => $db->table('ccact_call_lists_schedules')->where('id', $id)->update(self::scheduleValues($data)));
    }

    public function deleteSchedule(Site $site, int $id): void
    {
        $this->run($site, static fn(ConnectionInterface $db): int => $db->table('ccact_call_lists_schedules')->where('id', $id)->update(['deleted' => 1, 'deleted_ts' => self::now()]));
    }

    private function lists(ConnectionInterface $db): Builder
    {
        return $db->table('ccact_call_lists')->where('deleted', 0)->where('inactive', 0);
    }

    private function schedules(ConnectionInterface $db): Builder
    {
        return $db->table('ccact_call_lists_schedules')->where('deleted', 0)->orderBy('start_date')->orderBy('id');
    }

    /**
     * @template T
     *
     * @param  callable(ConnectionInterface): T  $query
     *
     * @return T
     */
    private function run(Site $site, callable $query): mixed
    {
        try {
            return $query($this->openAnswer->for($site));
        } catch (SiteDirectoryUnavailableException $e) {
            throw $e;
        } catch (Throwable $e) {
            $this->logger->error('On-call data of site {site}: {message}', ['site' => $site->id, 'message' => $e->getMessage()]);

            throw new SiteDirectoryUnavailableException('The OpenAnswer server could not be reached.', previous: $e);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function employeeValues(EmployeeData $data): array
    {
        return ['name' => $data->name, 'sort' => $data->sort, 'gender' => $data->gender->value, 'special_instructions' => $data->specialInstructions];
    }

    /**
     * Every time field is reset and then those of the schedule's type are set (.NET saveList).
     *
     * @return array<string, mixed>
     */
    private static function scheduleValues(ScheduleData $data): array
    {
        [$startDay, $endDay] = $data->dayRange?->stored() ?? [null, null];
        $values = [
            'list_type' => $data->type->value,
            'employee_ids' => implode(',', $data->employeeIds),
            'start_date' => $data->startDate !== null ? "{$data->startDate}:00" : null,
            'end_date' => $data->endDate !== null ? "{$data->endDate}:00" : null,
            'start_day' => $startDay,
            'end_day' => $endDay,
            'start_time' => $data->startTime !== null ? "{$data->startTime}:00" : null,
            'end_time' => $data->endTime !== null ? "{$data->endTime}:00" : null,
            'check_days' => $data->type === ScheduleType::Days ? 1 : 0,
        ];

        foreach (Weekday::cases() as $day) {
            $values[$day->column()] = in_array($day, $data->days, true) ? 1 : 0;
        }

        return $values;
    }

    /**
     * @param  list<EmployeeContact>  $contacts
     */
    private static function employeeFrom(stdClass $row, array $contacts = []): Employee
    {
        return new Employee(
            self::int($row->id),
            self::int($row->account_id),
            self::int($row->did_id),
            self::text($row->name),
            self::int($row->sort),
            Gender::tryFrom(self::int($row->gender)) ?? Gender::NotSpecified,
            self::text($row->special_instructions),
            $contacts,
        );
    }

    /**
     * @param  list<Schedule>  $schedules
     */
    private static function listFrom(stdClass $row, array $schedules): CallList
    {
        $id = self::int($row->id);

        return new CallList($id, self::int($row->account_id), self::int($row->did_id), self::text($row->title), array_values(array_filter(
            $schedules,
            static fn(Schedule $schedule): bool => $schedule->listId === $id,
        )));
    }

    private static function scheduleFrom(stdClass $row): Schedule
    {
        $ids = array_map(intval(...), array_filter(array_map(trim(...), explode(',', self::text($row->employee_ids))), is_numeric(...)));
        $days = array_values(array_filter(Weekday::cases(), static fn(Weekday $day): bool => (bool) ($row->{$day->column()} ?? false)));
        $dayRange = $row->start_day !== null && $row->end_day !== null ? DayRange::fromStored(self::int($row->start_day), self::int($row->end_day)) : null;

        return new Schedule(
            self::int($row->id),
            self::int($row->call_list_id),
            self::int($row->did_id),
            ScheduleType::tryFrom(self::text($row->list_type)) ?? ScheduleType::Always,
            array_values($ids),
            $days,
            self::time($row->start_time),
            self::time($row->end_time),
            self::dateTime($row->start_date),
            self::dateTime($row->end_date),
            $dayRange,
        );
    }

    /**
     * "HH:MM" of a TIME value.
     */
    private static function time(mixed $value): ?string
    {
        return preg_match('/^(\d{1,2}):(\d{2})/', self::text($value), $m) === 1 ? sprintf('%02d:%s', (int) $m[1], $m[2]) : null;
    }

    /**
     * "Y-m-d H:i" of a DATETIME value.
     */
    private static function dateTime(mixed $value): ?string
    {
        return preg_match('/^(\d{4}-\d{2}-\d{2})[ T](\d{2}:\d{2})/', self::text($value), $m) === 1 && $m[1] !== '0000-00-00' ? "{$m[1]} {$m[2]}" : null;
    }

    private static function notDeleted(Builder $query): Builder
    {
        return $query->where(static fn(Builder $q) => $q->whereNull('deleted')->orWhere('deleted', 0));
    }

    private static function account(stdClass $row): MinderAccount
    {
        return new MinderAccount(self::int($row->id), self::text($row->account_num), self::text($row->account_name));
    }

    private static function now(): string
    {
        return now('UTC')->format('Y-m-d H:i:s');
    }

    /**
     * @param  array<mixed>  $rows
     *
     * @return list<stdClass>
     */
    private static function rows(array $rows): array
    {
        return array_values(array_filter($rows, static fn(mixed $row): bool => $row instanceof stdClass));
    }

    private static function int(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
