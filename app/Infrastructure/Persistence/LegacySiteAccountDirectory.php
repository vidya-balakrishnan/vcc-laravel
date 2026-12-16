<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\SiteAccountDirectory;
use App\Application\DTOs\ClientAccount;
use App\Application\DTOs\ClientCallType;
use App\Exceptions\SiteDirectoryUnavailableException;
use App\Models\Site;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Database\DatabaseManager;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Reads client accounts through the replication server's accountList() procedure
 * and call types from the site's OpenAnswer database, like the .NET portal
 * (Globals.accountList, AdminController.GetMultisiteCalltypes).
 *
 * Improvements: bound parameters instead of string-built SQL, no SET GLOBAL on
 * the shared server, and results cached because the procedure is slow.
 */
final readonly class LegacySiteAccountDirectory implements SiteAccountDirectory
{
    public function __construct(
        private DatabaseManager $db,
        private Cache $cache,
        private OpenAnswerDatabase $openAnswer,
        private LoggerInterface $logger,
        private int $cacheSeconds = 600,
    ) {}

    public function accounts(Site $site): array
    {
        $database = (string) $site->savccReplicationDatabase;

        if ($database === '') {
            return [];
        }

        $rows = $this->read("accounts of site {$site->id}", fn(): array => $this->cache->remember(
            "vcc:site-accounts:{$database}",
            $this->cacheSeconds,
            fn(): array => $this->db->connection('replication')->select('CALL accountList(?)', [$database]),
        ));

        $accounts = [];

        foreach ($rows as $row) {
            $row = (array) $row;
            $number = self::text($row['account_num'] ?? null);

            if ($number !== '') {
                $accounts[$number] = new ClientAccount($number, self::text($row['account_name'] ?? null));
            }
        }

        $accounts = array_values($accounts);
        usort($accounts, static fn(ClientAccount $a, ClientAccount $b): int => strcasecmp($a->name, $b->name));

        return $accounts;
    }

    public function callTypes(Site $site, string $accountNumber): array
    {
        if ((string) $site->oaDatabase === '') {
            return [];
        }

        $rows = $this->read("call types of {$accountNumber} at site {$site->id}", fn(): array => $this->cache->remember(
            "vcc:call-types:{$site->id}:" . hash('xxh128', $accountNumber),
            $this->cacheSeconds,
            fn(): array => $this->openAnswer->for($site)->select(
                'SELECT ct.id, ct.title FROM ccact_calltypes ct
                 WHERE ct.deleted = 0 AND ct.account_id = (
                     SELECT a.id FROM ccact_accounts a WHERE a.account_num = ? AND a.deleted = 0 ORDER BY a.id LIMIT 1
                 )
                 ORDER BY ct.title',
                [$accountNumber],
            ),
        ));

        return array_values(array_map(static function (mixed $row): ClientCallType {
            $row = (array) $row;

            return new ClientCallType((int) self::text($row['id'] ?? null), self::text($row['title'] ?? null));
        }, $rows));
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    /**
     * @param  callable(): array<mixed>  $query
     *
     * @return array<mixed>
     */
    private function read(string $what, callable $query): array
    {
        try {
            return $query();
        } catch (Throwable $e) {
            $this->logger->error('Could not read {what}: {message}', ['what' => $what, 'message' => $e->getMessage()]);

            throw new SiteDirectoryUnavailableException("Could not read {$what}.", previous: $e);
        }
    }
}
