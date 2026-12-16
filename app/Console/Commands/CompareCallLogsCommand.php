<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Application\Contracts\CallLog;
use App\Application\DTOs\Calls\CallRecord;
use App\Application\DTOs\Calls\CallSearch;
use App\Domain\Calls\CallKind;
use App\Domain\Calls\TimeWindow;
use App\Models\Site;
use DateTimeImmutable;
use Illuminate\Console\Command;
use Illuminate\Database\DatabaseManager;
use Throwable;

/**
 * Read-only check that the Laravel call log returns what the .NET procedures return.
 *
 * Runs getCallLogs / getCallLogCount and the new query with the same filters on the
 * replication server and lists every difference. Nothing is written.
 */
final class CompareCallLogsCommand extends Command
{
    protected $signature = 'calls:compare
        {site : Site number, e.g. 062}
        {--account= : One account number (default: all accounts)}
        {--search= : Text search (unique id, DID/DOD, caller id, agent)}
        {--from= : Start, "Y-m-d H:i:s" in the site time zone}
        {--to= : End, "Y-m-d H:i:s" in the site time zone (default: end of the start day)}
        {--rows=250 : How many of the newest calls to compare (max 1000)}';

    protected $description = 'Compare the Laravel call log with the .NET getCallLogs procedure (read-only)';

    public function handle(DatabaseManager $db, CallLog $calls): int
    {
        $site = Site::query()->where('siteNum', (string) $this->argument('site'))->first();

        if (! $site instanceof Site) {
            $this->error('No site with that number.');

            return self::FAILURE;
        }

        $account = self::clean($this->option('account'));
        $search = self::clean($this->option('search'));
        $from = self::clean($this->option('from'));
        $to = self::clean($this->option('to')) ?? ($from === null ? null : substr($from, 0, 10) . ' 23:59:59');
        $rows = max(1, min(1000, (int) self::clean($this->option('rows'))));

        $this->components->info("Site {$site->label()} · account " . ($account ?? 'all') . ' · search ' . ($search ?? 'none') . ' · ' . ($from === null ? 'default period' : "{$from} → {$to}"));

        $arguments = [$account ?? '0', (string) $site->oaReplicationDatabase, (string) $site->xcallyReplicationDatabase, (string) $site->savccReplicationDatabase, 0, $search, $from, $to];

        try {
            $oldCount = (int) self::value((array) ($db->connection('replication')->select('CALL getCallLogCount(?, ?, ?, ?, ?, ?, ?, ?)', $arguments)[0] ?? []), 'Cnt');
            $old = array_values(array_map(self::fromProcedure(...), $db->connection('replication')->select('CALL getCallLogs(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [...$arguments, 0, $rows, (int) $site->hasSegmentLog])));

            $window = $from === null ? null : new TimeWindow(new DateTimeImmutable($from), new DateTimeImmutable((string) $to));
            $page = $calls->search(new CallSearch($site, $account === null ? null : [$account], $search, $window, 1, $rows, [], config()->integer('vcc.calls.recent_days', 30)));
        } catch (Throwable $e) {
            $this->error('Could not run the comparison: ' . $e->getMessage());

            return self::FAILURE;
        }

        $new = array_map(self::fromLaravel(...), $page->calls);
        $differences = $this->differences($old, $new);

        $this->table(['', '.NET procedure', 'Laravel'], [
            ['Total calls', number_format($oldCount), number_format($page->total)],
            ['Rows compared', count($old), count($new)],
            ['Rows that differ', '', count($differences)],
        ]);

        if ($differences !== []) {
            $this->table(['#', 'Field', '.NET procedure', 'Laravel'], array_slice($differences, 0, 50));
            $this->components->warn('Differences found. Investigate them before relying on the Laravel call log.');

            return self::FAILURE;
        }

        if ($oldCount !== $page->total) {
            $this->components->warn('The rows match but the totals differ (the .NET count skips the "node" rule and counts duplicates).');

            return self::FAILURE;
        }

        $this->components->info('No differences.');

        return self::SUCCESS;
    }

    /**
     * @param  list<array<string, string>>  $old
     * @param  list<array<string, string>>  $new
     *
     * @return list<array{0: int, 1: string, 2: string, 3: string}>
     */
    private function differences(array $old, array $new): array
    {
        $differences = [];

        foreach (range(0, max(count($old), count($new)) - 1) as $index) {
            foreach (array_keys(($old[$index] ?? []) + ($new[$index] ?? [])) as $field) {
                $before = $old[$index][$field] ?? '(missing row)';
                $after = $new[$index][$field] ?? '(missing row)';

                if ($before !== $after) {
                    $differences[] = [$index + 1, $field, $before, $after];
                }
            }
        }

        return $differences;
    }

    /**
     * @return array<string, string>
     */
    private static function fromProcedure(mixed $row): array
    {
        $row = (array) $row;
        $agent = self::value($row, 'username');

        return [
            'unique id' => self::value($row, 'unique_id'),
            'account' => self::value($row, 'account_name'),
            'agent' => strtolower($agent) === 'twilio' ? 'agent' : $agent,
            'DID/DOD' => self::value($row, 'did_number'),
            'caller id' => self::value($row, 'callerid'),
            'start' => self::value($row, 'start_time'),
            'end' => self::value($row, 'end_time'),
            'type' => match (true) {
                self::value($row, 'enterqueue') === '2' => 'manual',
                self::value($row, 'patched') === 'Y' => 'transfer',
                self::value($row, 'enterqueue') === '1' => 'inbound',
                default => 'outbound',
            },
            'recording' => in_array(self::value($row, 'rid'), ['', '0'], true) ? 'no' : 'yes',
            'segment log' => in_array(self::value($row, 'hasLog'), ['1', "\x01"], true) ? 'yes' : 'no',
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function fromLaravel(CallRecord $call): array
    {
        return [
            'unique id' => $call->displayId,
            'account' => $call->accountName,
            'agent' => $call->agent,
            'DID/DOD' => $call->did,
            'caller id' => $call->callerId,
            'start' => $call->start->format('Y-m-d H:i:s'),
            'end' => $call->end->format('Y-m-d H:i:s'),
            'type' => match ($call->kind) {
                CallKind::ManualEntry => 'manual',
                CallKind::Transfer, CallKind::SurveyTransfer => 'transfer',
                CallKind::Inbound => 'inbound',
                CallKind::Outbound => 'outbound',
            },
            'recording' => $call->hasRecording ? 'yes' : 'no',
            'segment log' => $call->hasSegments ? 'yes' : 'no',
        ];
    }

    /**
     * @param  array<array-key, mixed>  $row
     */
    private static function value(array $row, string $key): string
    {
        $value = $row[$key] ?? null;

        return is_scalar($value) ? trim((string) $value) : '';
    }

    private static function clean(mixed $value): ?string
    {
        $value = is_scalar($value) ? trim((string) $value) : '';

        return $value === '' ? null : $value;
    }
}
