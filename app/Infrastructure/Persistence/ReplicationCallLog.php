<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\CallLog;
use App\Application\DTOs\Calls\CallLogPage;
use App\Application\DTOs\Calls\CallRecord;
use App\Application\DTOs\Calls\CallSearch;
use App\Application\DTOs\Calls\CallSegment;
use App\Application\DTOs\Calls\ChildCall;
use App\Application\DTOs\ClientAccount;
use App\Domain\Calls\CallDuration;
use App\Domain\Calls\CallKind;
use App\Domain\Calls\CallTimeZones;
use App\Exceptions\CallLogUnavailableException;
use App\Models\Site;
use DateTimeImmutable;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Query\Builder;
use Psr\Log\LoggerInterface;
use stdClass;
use Throwable;

/**
 * Reads a site's calls from the replication server, replacing the .NET procedures
 * getCallLogs, getCallLogCount, getChildCalls and getSegmentLogs.
 *
 * Same rules as the procedures, with these fixes:
 * - every value is a bound parameter (the procedures pasted search text, account and dates into SQL);
 * - the database returns one page (the procedures copied every matching call into a temp table first)
 *   and the total is a plain count;
 * - recordings, messages, segment flags and transfers are looked up for the page only, in one query each;
 * - the count uses exactly the same filters as the list.
 */
final readonly class ReplicationCallLog implements CallLog
{
    private const string NO_END = '0000-00-00 00:00:00';

    /** OpenAnswer rows that are not real calls but carry a message (.NET "Manual Entry"). */
    private const array MANUAL_ENTRY_IDS = ['TESTCALL', 'ClientGenerated'];

    private const array SEGMENT_TYPES = [
        'I' => 'Inbound',
        'IT' => 'Caller Intro/Transfer (Internal)',
        'ET' => 'Caller Intro/Transfer (External)',
    ];

    public function __construct(
        private DatabaseManager $db,
        private LoggerInterface $logger,
    ) {}

    public function search(CallSearch $search): CallLogPage
    {
        return $this->read("calls of site {$search->site->id}", function () use ($search): CallLogPage {
            [$calls, $manual] = $this->sources($search);

            // Calls and OpenAnswer entries never overlap, so each source is counted on its own.
            $total = $calls->count() + ($manual?->count() ?? 0);

            // Each source returns only its newest rows up to the end of the page, then the two are merged.
            $newest = $search->offset() + $search->perPage;
            $page = $calls->clone()->orderByDesc('xc.CallEndTime')->limit($newest);

            if ($manual !== null) {
                $page->unionAll($manual->clone()->orderByDesc('c.end_time')->limit($newest));
            }

            $rows = $this->connection()->query()->fromSub($page, 'calls')
                ->orderByDesc('end_time')
                ->offset($search->offset())
                ->limit($search->perPage)
                ->get()
                ->all();
            $rows = array_values(array_filter($rows, static fn(mixed $row): bool => $row instanceof stdClass));

            return new CallLogPage($this->records($search, $rows), $total);
        });
    }

    public function children(Site $site, string $callId): array
    {
        return $this->read("child calls of {$callId}", function () use ($site, $callId): array {
            $rows = $this->connection()->table(self::database($site->savccReplicationDatabase) . '.call_data')
                ->select(['SourceCallID', 'DOD', 'CallStartTime', 'CallEndTime', 'AgentName'])
                ->where('ParentCallID', $callId)
                ->whereNotNull('CallEndTime')
                ->orderBy('CallEndTime')
                ->get()
                ->all();
            $rows = array_values(array_filter($rows, static fn(mixed $row): bool => $row instanceof stdClass));

            $recorded = $this->recordedCalls($site, array_values(array_map(static fn(stdClass $row): string => self::text($row->SourceCallID), $rows)));

            return array_map(static fn(stdClass $row): ChildCall => new ChildCall(
                callId: self::text($row->SourceCallID),
                agent: self::agent($row->AgentName),
                dod: self::text($row->DOD),
                start: self::time($row->CallStartTime),
                end: self::time($row->CallEndTime),
                hasRecording: isset($recorded[self::text($row->SourceCallID)]),
            ), $rows);
        });
    }

    public function segments(Site $site, string $callId): array
    {
        return $this->read("segments of {$callId}", function () use ($site, $callId): array {
            $rows = $this->connection()->table(self::database($site->savccReplicationDatabase) . '.call_segments')
                ->select(['agent', 'related_uid', 'recording_uid', 'start_time', 'end_time', 'segment_type'])
                ->where('parent_uid', $callId)
                ->whereNotNull('start_time')
                ->orderBy('start_time')
                ->get()
                ->all();

            $firstStart = $rows === [] ? null : self::text($rows[0]->start_time);
            $complete = array_values(array_filter($rows, static fn(stdClass $row): bool => self::text($row->end_time) !== ''));
            $parentStart = $complete === [] ? null : self::time($complete[0]->start_time);

            return array_map(static function (stdClass $row) use ($firstStart, $parentStart): CallSegment {
                $code = self::text($row->segment_type);
                $type = self::SEGMENT_TYPES[$code] ?? ($code === 'O' && self::text($row->start_time) === $firstStart ? 'Outbound' : 'Patch');
                $start = self::time($row->start_time);
                $recording = self::text($row->recording_uid);

                return new CallSegment(
                    agent: self::agent($row->agent),
                    relatedId: self::text($row->related_uid),
                    recordingId: $recording === '' ? null : $recording,
                    start: $start,
                    end: self::time($row->end_time),
                    type: $type,
                    playFromSecond: $type === 'Patch' && $parentStart !== null ? max(0, $start->getTimestamp() - $parentStart->getTimestamp()) : 0,
                );
            }, $complete);
        });
    }

    public function accountOf(Site $site, string $callId): ?string
    {
        return $this->read("account of {$callId}", function () use ($site, $callId): ?string {
            $table = self::database($site->savccReplicationDatabase) . '.call_data';
            $call = $this->connection()->table($table)->where('SourceCallID', $callId)->first(['ClientID', 'ParentCallID']);

            if (! $call instanceof stdClass) {
                return null;
            }

            $parentId = self::text($call->ParentCallID);

            if ($parentId !== '') {
                $parent = $this->connection()->table($table)->where('SourceCallID', $parentId)->value('ClientID');
                $call->ClientID = $parent ?? $call->ClientID;
            }

            $account = self::text($call->ClientID);

            return $account === '' ? null : $account;
        });
    }

    public function recordingPath(Site $site, string $callId): ?string
    {
        return $this->read("recording of {$callId}", function () use ($site, $callId): ?string {
            $database = self::optionalDatabase($site->xcallyReplicationDatabase);

            if ($database === null) {
                return null;
            }

            $path = self::text($this->connection()->table("{$database}.voice_recordings")->where('uniqueid', $callId)->orderBy('id')->value('value'));

            return $path === '' ? null : $path;
        });
    }

    public function openAnswerAccount(Site $site, int $accountId): ?ClientAccount
    {
        return $this->read("OpenAnswer account {$accountId}", function () use ($site, $accountId): ?ClientAccount {
            $database = self::optionalDatabase($site->oaReplicationDatabase);
            $row = $database === null ? null : $this->connection()->table("{$database}.ccact_accounts")->where('id', $accountId)->first(['account_num', 'account_name']);

            return $row instanceof stdClass ? new ClientAccount(self::text($row->account_num), self::text($row->account_name)) : null;
        });
    }

    /**
     * Calls from call_data and, when the site has OpenAnswer, its manual entries; unordered and unpaged.
     *
     * @return array{0: Builder, 1: Builder|null}
     */
    private function sources(CallSearch $search): array
    {
        $site = $search->site;
        $savcc = self::database($site->savccReplicationDatabase);
        $motion = self::optionalDatabase($site->xcallyReplicationDatabase);
        $openAnswer = self::optionalDatabase($site->oaReplicationDatabase);

        $calls = $this->connection()->table("{$savcc}.call_data as xc")
            ->select([
                'xc.SourceCallID as call_id', 'xc.ClientID as account_number', 'xc.ClientName as account_name',
                'xc.AgentName as agent', 'xc.DID as did', 'xc.DOD as dod', 'xc.ANI as caller_id',
                'xc.CallStartTime as start_time', 'xc.CallEndTime as end_time', 'xc.CallType as call_type',
                'xc.Patched as patched', 'xc.TalkTime as talk_time', $this->connection()->raw('NULL as message_id'),
            ])
            ->whereNull('xc.ParentCallID')
            ->whereNotNull('xc.CallEndTime')
            ->where('xc.CallEndTime', '!=', self::NO_END);

        // The procedures keep unanswered calls when a database name contains "node".
        if (! str_contains(strtolower($savcc . ' ' . $motion), 'node')) {
            $calls->where(static fn(Builder $query) => $query->where('xc.TalkTime', '>', 0)->orWhere('xc.PatchTime', '>', 0));
        }

        $this->filter($calls, $search, 'xc.ClientID', ['xc.SourceCallID', 'xc.DID', 'xc.ANI', 'xc.AgentName'], 'xc.CallStartTime', 'xc.CallEndTime');

        if ($openAnswer === null) {
            return [$calls, null];
        }

        $manual = $this->connection()->table("{$openAnswer}.ccact_call_logs as c")
            ->join("{$openAnswer}.ccact_messages as m", 'm.call_id', '=', 'c.id')
            ->leftJoin("{$openAnswer}.ccact_accounts as a", 'a.id', '=', 'c.account_id')
            ->leftJoin("{$openAnswer}.ccact_users as u", 'u.id', '=', 'c.user_id')
            ->select([
                'c.unique_id as call_id', 'a.account_num as account_number', 'a.account_name as account_name',
                'u.username as agent', 'c.did_number as did', $this->connection()->raw("'' as dod"),
                $this->connection()->raw("'' as caller_id"), 'c.start_time as start_time', 'c.end_time as end_time',
                $this->connection()->raw("'M' as call_type"), $this->connection()->raw("'N' as patched"),
                $this->connection()->raw('NULL as talk_time'), 'm.id as message_id',
            ])
            ->whereIn('c.unique_id', self::MANUAL_ENTRY_IDS)
            ->where('c.end_time', '!=', self::NO_END);

        $this->filter($manual, $search, 'a.account_num', ['c.unique_id', 'c.did_number', 'u.username'], 'c.start_time', 'c.end_time');

        return [$calls, $manual];
    }

    /**
     * @param  list<literal-string>  $searchColumns  fixed column names (never user input)
     */
    private function filter(Builder $query, CallSearch $search, string $accountColumn, array $searchColumns, string $startColumn, string $endColumn): void
    {
        if ($search->accounts !== null) {
            $search->accounts === []
                ? $query->whereRaw('1 = 0')
                : $query->whereIn($accountColumn, $search->accounts);
        }

        if ($search->text !== null) {
            // "!" escapes % and _ so the text is matched literally on both MySQL and SQLite.
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search->text) . '%';

            $query->where(static function (Builder $query) use ($searchColumns, $like): void {
                foreach ($searchColumns as $column) {
                    $query->orWhereRaw("{$column} LIKE ? ESCAPE '!'", [$like]);
                }
            });
        }

        if ($search->window !== null) {
            $from = $search->window->from->format('Y-m-d H:i:s');
            $to = $search->window->to->format('Y-m-d H:i:s');

            $query->where(static fn(Builder $query) => $query
                ->where(static fn(Builder $query) => $query->where($startColumn, '>=', $from)->where($startColumn, '<=', $to))
                ->orWhere(static fn(Builder $query) => $query->where($endColumn, '>=', $from)->where($endColumn, '<=', $to)));
        }

        if ($search->text === null && $search->window === null) {
            $zone = CallTimeZones::zone($search->site->tz);
            $since = (new DateTimeImmutable('today', $zone))->modify("-{$search->recentDays} days");

            $query->where($endColumn, '>=', $since->format('Y-m-d H:i:s'));
        }
    }

    /**
     * @param  list<stdClass>  $rows
     *
     * @return list<CallRecord>
     */
    private function records(CallSearch $search, array $rows): array
    {
        $site = $search->site;
        $callIds = [];
        $inboundIds = [];
        $transferIds = [];

        foreach ($rows as $row) {
            if (self::text($row->call_type) === 'M') {
                continue;
            }

            $callIds[] = self::text($row->call_id);

            if (self::text($row->call_type) === 'I') {
                $inboundIds[] = self::text($row->call_id);
            }

            if (self::text($row->patched) === 'Y') {
                $transferIds[] = self::text($row->call_id);
            }
        }

        $recorded = $this->recordedCalls($site, $callIds);
        $messages = $this->inboundMessages($site, $inboundIds);
        $segmented = $this->segmentedCalls($site, $callIds);
        $surveys = $this->surveyTransfers($site, $transferIds, $search->surveyDids);

        return array_map(static function (stdClass $row) use ($recorded, $messages, $segmented, $surveys): CallRecord {
            $manual = self::text($row->call_type) === 'M';
            $id = self::text($row->call_id);
            $did = self::text($row->did);

            $kind = match (true) {
                $manual => CallKind::ManualEntry,
                self::text($row->patched) === 'Y' => isset($surveys[$id]) ? CallKind::SurveyTransfer : CallKind::Transfer,
                self::text($row->call_type) === 'I' => CallKind::Inbound,
                default => CallKind::Outbound,
            };

            return new CallRecord(
                callId: $manual ? null : $id,
                displayId: $manual ? ($id === 'ClientGenerated' ? 'Client Generated' : 'NA') : $id,
                accountNumber: self::text($row->account_number),
                accountName: self::text($row->account_name),
                agent: self::agent($row->agent),
                did: $did !== '' ? $did : self::text($row->dod),
                callerId: self::text($row->caller_id),
                start: self::time($row->start_time),
                end: self::time($row->end_time),
                kind: $kind,
                messageId: $manual ? (int) self::text($row->message_id) : ($messages[$id] ?? null),
                hasRecording: isset($recorded[$id]),
                hasSegments: isset($segmented[$id]),
                hasChildren: self::text($row->patched) === 'Y',
                talkTime: CallDuration::talk($row->talk_time),
            );
        }, $rows);
    }

    /**
     * @param  list<string>  $callIds
     *
     * @return array<string, true>
     */
    private function recordedCalls(Site $site, array $callIds): array
    {
        $database = self::optionalDatabase($site->xcallyReplicationDatabase);

        if ($database === null || $callIds === []) {
            return [];
        }

        return self::keys($this->connection()->table("{$database}.voice_recordings")->whereIn('uniqueid', $callIds)->distinct()->pluck('uniqueid')->all());
    }

    /**
     * Messages taken on inbound calls (.NET looked each one up in OpenAnswer while drawing the row).
     *
     * @param  list<string>  $callIds
     *
     * @return array<string, int>
     */
    private function inboundMessages(Site $site, array $callIds): array
    {
        $database = self::optionalDatabase($site->oaReplicationDatabase);

        if ($database === null || $callIds === []) {
            return [];
        }

        $rows = $this->connection()->table("{$database}.ccact_call_logs as c")
            ->join("{$database}.ccact_messages as m", 'm.call_id', '=', 'c.id')
            ->whereIn('c.unique_id', $callIds)
            ->groupBy('c.unique_id')
            ->selectRaw('c.unique_id as call_id, MIN(m.id) as message_id')
            ->get();

        $messages = [];

        foreach ($rows as $row) {
            $messages[self::text($row->call_id)] = (int) self::text($row->message_id);
        }

        return $messages;
    }

    /**
     * @param  list<string>  $callIds
     *
     * @return array<string, true>
     */
    private function segmentedCalls(Site $site, array $callIds): array
    {
        if ($site->hasSegmentLog !== true && (int) $site->hasSegmentLog !== 1 || $callIds === []) {
            return [];
        }

        return self::keys($this->connection()->table(self::database($site->savccReplicationDatabase) . '.call_segments')
            ->whereIn('parent_uid', $callIds)->distinct()->pluck('parent_uid')->all());
    }

    /**
     * Transfers whose only leg went to one of the site's survey numbers.
     *
     * @param  list<string>  $callIds
     * @param  list<string>  $surveyDids
     *
     * @return array<string, true>
     */
    private function surveyTransfers(Site $site, array $callIds, array $surveyDids): array
    {
        if ($callIds === [] || $surveyDids === []) {
            return [];
        }

        $legs = [];

        foreach ($this->connection()->table(self::database($site->savccReplicationDatabase) . '.call_data')
            ->whereIn('ParentCallID', $callIds)->get(['ParentCallID', 'DOD']) as $leg) {
            $legs[self::text($leg->ParentCallID)][] = self::text($leg->DOD);
        }

        $surveys = [];

        foreach ($legs as $parent => $destinations) {
            if (count($destinations) === 1 && in_array($destinations[0], $surveyDids, true)) {
                $surveys[$parent] = true;
            }
        }

        return $surveys;
    }

    private function connection(): Connection
    {
        return $this->db->connection('replication');
    }

    /**
     * @template T
     *
     * @param  callable(): T  $query
     *
     * @return T
     */
    private function read(string $what, callable $query): mixed
    {
        try {
            return $query();
        } catch (CallLogUnavailableException $e) {
            throw $e;
        } catch (Throwable $e) {
            $this->logger->error('Could not read {what}: {message}', ['what' => $what, 'message' => $e->getMessage()]);

            throw new CallLogUnavailableException("Could not read {$what}.", previous: $e);
        }
    }

    /**
     * Database names come from the sites table; only plain identifiers are accepted.
     */
    private static function database(mixed $name): string
    {
        return self::optionalDatabase($name) ?? throw new CallLogUnavailableException('The site has no valid call database configured.');
    }

    private static function optionalDatabase(mixed $name): ?string
    {
        $name = self::text($name);

        if ($name === '') {
            return null;
        }

        if (preg_match('/^\w+$/', $name) !== 1) {
            throw new CallLogUnavailableException('The site has an invalid database name configured.');
        }

        return $name;
    }

    /**
     * @param  array<mixed>  $values
     *
     * @return array<string, true>
     */
    private static function keys(array $values): array
    {
        $keys = [];

        foreach ($values as $value) {
            $keys[self::text($value)] = true;
        }

        return $keys;
    }

    private static function agent(mixed $value): string
    {
        $agent = self::text($value);

        return strtolower($agent) === 'twilio' ? 'agent' : $agent;
    }

    private static function time(mixed $value): DateTimeImmutable
    {
        return new DateTimeImmutable(self::text($value) ?: '1970-01-01 00:00:00');
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
