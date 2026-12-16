<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\CallScripts;
use App\Exceptions\CallLogUnavailableException;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Database\DatabaseManager;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Reads CallScripter through its procedures (.NET CallsController: sp_CheckCSDataAvailabilityByUniqueID
 * per row, ViewCSData → sp_ScriptDataByUniqueID).
 *
 * Unlike .NET, answers are cached (a call that has script data keeps it), an unreachable
 * server is skipped for two minutes instead of being retried on every row, and errors are
 * logged instead of emailed.
 */
final readonly class SqlServerCallScripts implements CallScripts
{
    private const string DOWN = 'vcc:callscripter:down';

    public function __construct(
        private DatabaseManager $db,
        private Cache $cache,
        private LoggerInterface $logger,
    ) {}

    public function withData(array $callIds): array
    {
        if (! $this->configured() || $this->cache->has(self::DOWN)) {
            return [];
        }

        $found = [];

        try {
            foreach (array_unique($callIds) as $callId) {
                $cached = $this->cache->get("vcc:callscripter:{$callId}");

                if (! is_bool($cached)) {
                    $rows = $this->db->connection('callscripter')->select('EXEC dbo.sp_CheckCSDataAvailabilityByUniqueID ?', [$callId]);
                    $first = array_values((array) ($rows[0] ?? []))[0] ?? 0;
                    $cached = is_numeric($first) && (int) $first !== 0;

                    // Script data does not disappear; a call without it may still get it shortly.
                    $this->cache->put("vcc:callscripter:{$callId}", $cached, $cached ? 86_400 : 300);
                }

                if ($cached) {
                    $found[$callId] = true;
                }
            }
        } catch (Throwable $e) {
            $this->logger->warning('Call Scripter is unavailable: {message}', ['message' => $e->getMessage()]);
            $this->cache->put(self::DOWN, true, 120);
        }

        return $found;
    }

    public function fields(string $callId): array
    {
        if (! $this->configured()) {
            throw new CallLogUnavailableException('Call Scripter is not configured.');
        }

        try {
            $rows = $this->db->connection('callscripter')->select('EXEC dbo.sp_ScriptDataByUniqueID ?', [$callId]);
        } catch (Throwable $e) {
            $this->logger->error('Could not read script data of {call}: {message}', ['call' => $callId, 'message' => $e->getMessage()]);

            throw new CallLogUnavailableException('Could not read script data.', previous: $e);
        }

        return array_values(array_map(static function (mixed $row): array {
            $row = (array) $row;

            return [
                'field' => is_scalar($row['Field_Name'] ?? null) ? trim((string) $row['Field_Name']) : '',
                'value' => is_scalar($row['data'] ?? null) ? trim((string) $row['data']) : '',
            ];
        }, $rows));
    }

    /**
     * The pdo_sqlsrv extension is optional; without it (or a host) the feature is simply off.
     */
    private function configured(): bool
    {
        return extension_loaded('pdo_sqlsrv') && config()->string('database.connections.callscripter.host', '') !== '';
    }
}
