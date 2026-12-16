<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\MessageMinders;
use App\Application\DTOs\Minders\MessageMinder;
use App\Application\DTOs\Minders\MessageMinderData;
use App\Application\DTOs\Minders\MinderAccount;
use App\Application\DTOs\Minders\MinderDid;
use App\Application\DTOs\Minders\MinderOption;
use App\Exceptions\SiteDirectoryUnavailableException;
use App\Models\Site;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Psr\Log\LoggerInterface;
use stdClass;
use Throwable;

/**
 * Message minders on the site's OpenAnswer server (.NET MindersController with the
 * vcc_minders and OA models). The DID list replaces the getDIDs procedure, which pasted
 * the account into SQL; everything here uses bound parameters, and labels are looked up
 * once per list instead of once per row.
 */
final readonly class OpenAnswerMessageMinders implements MessageMinders
{
    public function __construct(
        private OpenAnswerDatabase $openAnswer,
        private LoggerInterface $logger,
    ) {}

    public function accounts(Site $site): array
    {
        return $this->read($site, fn(ConnectionInterface $db): array => array_map(
            static fn(stdClass $row): MinderAccount => self::account($row),
            self::rows($db->table('ccact_accounts')->where('deleted', 0)->orderBy('account_name')->get(['id', 'account_num', 'account_name'])->all()),
        ));
    }

    public function dids(Site $site, int $accountId): array
    {
        return $this->read($site, function (ConnectionInterface $db) use ($accountId): array {
            $account = $db->table('ccact_accounts')->where('id', $accountId)->first(['id', 'account_num', 'account_name']);

            if (! $account instanceof stdClass) {
                return [];
            }

            $rows = $db->table('ccact_did_numbers as d')
                ->join('ccact_did_numbers_entries as dn', 'dn.did_id', '=', 'd.id')
                ->where('d.account_id', $accountId)->where('d.status', 1)->where('d.deleted', 0)
                ->orderBy('d.company')->orderBy('dn.id')
                ->get(['d.id', 'd.company', 'dn.number'])->all();

            return array_map(static fn(stdClass $row): MinderDid => new MinderDid((int) self::text($row->id), self::text($row->company), self::text($row->number), self::account($account)), self::rows($rows));
        });
    }

    public function did(Site $site, int $didId): ?MinderDid
    {
        return $this->read($site, function (ConnectionInterface $db) use ($didId): ?MinderDid {
            $row = $db->table('ccact_did_numbers as d')
                ->join('ccact_accounts as a', 'a.id', '=', 'd.account_id')
                ->where('d.id', $didId)
                ->first(['d.id', 'd.company', 'a.id as account_id', 'a.account_num', 'a.account_name']);

            if (! $row instanceof stdClass) {
                return null;
            }

            $number = self::text($db->table('ccact_did_numbers_entries')->where('did_id', $didId)->orderBy('id')->value('number'));
            $account = new MinderAccount((int) self::text($row->account_id), self::text($row->account_num), self::text($row->account_name));

            return new MinderDid((int) self::text($row->id), self::text($row->company), $number, $account);
        });
    }

    public function callTypes(Site $site, int $didId): array
    {
        return $this->read($site, fn(ConnectionInterface $db): array => array_map(
            static fn(stdClass $row): MinderOption => new MinderOption((int) self::text($row->id), self::text($row->title)),
            self::rows(self::notDeleted($db->table('ccact_calltypes')->where('did_id', $didId), 'deleted')->orderBy('title')->get(['id', 'title'])->all()),
        ));
    }

    public function contacts(Site $site, int $didId): array
    {
        return $this->read($site, function (ConnectionInterface $db) use ($didId): array {
            $rows = self::notDeleted($db->table('ccact_employees as e'), 'e.deleted')
                ->join('ccact_employees_contacts as c', 'c.employee_id', '=', 'e.id')
                ->where('e.did_id', $didId)
                ->orderBy('e.name')->orderBy('c.label')
                ->get(['c.id', 'e.name', 'c.label', 'c.contact'])->all();

            return array_map(static fn(stdClass $row): MinderOption => new MinderOption(
                (int) self::text($row->id),
                self::text($row->name) . ' - ' . self::text($row->label) . ' - ' . self::text($row->contact),
                self::text($row->name),
            ), self::rows($rows));
        });
    }

    public function forDid(Site $site, int $didId): array
    {
        return $this->read($site, function (ConnectionInterface $db) use ($didId): array {
            $minders = array_map(self::minder(...), self::rows($this->minders($db)->where('did', $didId)->orderBy('id')->get()->all()));

            $titles = $db->table('ccact_calltypes')->whereIn('id', array_map(static fn(MessageMinder $m): int => $m->callTypeId, $minders))->pluck('title', 'id')->all();
            $contacts = [];

            foreach (self::rows($db->table('ccact_employees_contacts as c')->leftJoin('ccact_employees as e', 'e.id', '=', 'c.employee_id')
                ->whereIn('c.id', array_map(static fn(MessageMinder $m): int => $m->contactId, $minders))
                ->get(['c.id', 'e.name', 'c.label', 'c.contact'])->all()) as $row) {
                $contacts[(int) self::text($row->id)] = [self::text($row->name), self::text($row->label) . ' - ' . self::text($row->contact)];
            }

            return array_map(static fn(MessageMinder $m): MessageMinder => new MessageMinder(
                $m->id,
                $m->accountId,
                $m->didId,
                $m->callTypeId,
                $m->contactId,
                $m->minutes,
                self::text($titles[$m->callTypeId] ?? null) ?: 'Unknown call type',
                $contacts[$m->contactId][0] ?? 'Unknown contact',
                $contacts[$m->contactId][1] ?? '',
            ), $minders);
        });
    }

    public function find(Site $site, int $id): ?MessageMinder
    {
        return $this->read($site, function (ConnectionInterface $db) use ($id): ?MessageMinder {
            $row = $this->minders($db)->where('id', $id)->first();

            return $row instanceof stdClass ? self::minder($row) : null;
        });
    }

    public function exists(Site $site, MinderDid $did, MessageMinderData $data, ?int $exceptId = null): bool
    {
        return $this->read($site, fn(ConnectionInterface $db): bool => $this->minders($db)
            ->where('account', $did->account->id)->where('did', $did->id)
            ->where('callType', $data->callTypeId)->where('contact', $data->contactId)
            ->when($exceptId !== null, static fn(Builder $query) => $query->where('id', '!=', $exceptId))
            ->exists());
    }

    public function create(Site $site, MinderDid $did, MessageMinderData $data): int
    {
        return $this->read($site, fn(ConnectionInterface $db): int => (int) $this->minders($db)->insertGetId([
            'account' => $did->account->id,
            'did' => $did->id,
            'callType' => $data->callTypeId,
            'contact' => $data->contactId,
            'minutes' => $data->minutes,
        ]));
    }

    public function update(Site $site, int $id, MessageMinderData $data): void
    {
        $this->read($site, fn(ConnectionInterface $db): int => $this->minders($db)->where('id', $id)
            ->update(['callType' => $data->callTypeId, 'contact' => $data->contactId, 'minutes' => $data->minutes]));
    }

    public function delete(Site $site, int $id): void
    {
        $this->read($site, fn(ConnectionInterface $db): int => $this->minders($db)->where('id', $id)->delete());
    }

    private function minders(ConnectionInterface $db): Builder
    {
        $database = config()->string('vcc.minders.message_database', 'vcc_minders');

        if (preg_match('/^\w+$/', $database) !== 1) {
            throw new SiteDirectoryUnavailableException('The minders database name is not valid.');
        }

        return $db->table("{$database}.message_minders");
    }

    /**
     * @template T
     *
     * @param  callable(ConnectionInterface): T  $query
     *
     * @return T
     */
    private function read(Site $site, callable $query): mixed
    {
        try {
            return $query($this->openAnswer->for($site));
        } catch (SiteDirectoryUnavailableException $e) {
            throw $e;
        } catch (Throwable $e) {
            $this->logger->error('Minders of site {site}: {message}', ['site' => $site->id, 'message' => $e->getMessage()]);

            throw new SiteDirectoryUnavailableException('The OpenAnswer server could not be reached.', previous: $e);
        }
    }

    private static function notDeleted(Builder $query, string $column): Builder
    {
        return $query->where(static fn(Builder $q) => $q->whereNull($column)->orWhere($column, 0));
    }

    private static function account(stdClass $row): MinderAccount
    {
        return new MinderAccount((int) self::text($row->id), self::text($row->account_num), self::text($row->account_name));
    }

    private static function minder(stdClass $row): MessageMinder
    {
        return new MessageMinder(
            (int) self::text($row->id),
            (int) self::text($row->account),
            (int) self::text($row->did),
            (int) self::text($row->callType),
            (int) self::text($row->contact),
            (int) self::text($row->minutes),
        );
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

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
