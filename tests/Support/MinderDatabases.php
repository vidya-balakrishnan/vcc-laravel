<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Infrastructure\Persistence\OpenAnswerDatabase;
use App\Models\Site;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;

/**
 * The vcc_minders tables as in-memory SQLite databases: system_minders on the central
 * `minders` connection, and a site's OpenAnswer database with vcc_minders.message_minders
 * attached, reached through the same OpenAnswerDatabase code as production.
 */
final class MinderDatabases
{
    private function __construct(private readonly ConnectionInterface $db) {}

    public static function message(Site $site): self
    {
        config(['database.connections.oa' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false]]);
        $site->forceFill(['oaDatabase' => ':memory:'])->save();
        DB::purge("oa_site_{$site->id}");

        $db = app(OpenAnswerDatabase::class)->for($site);
        $db->statement("ATTACH DATABASE ':memory:' AS vcc_minders");
        $db->statement('CREATE TABLE ccact_accounts (id INTEGER PRIMARY KEY, account_num TEXT, account_name TEXT, deleted INTEGER DEFAULT 0)');
        $db->statement('CREATE TABLE ccact_did_numbers (id INTEGER PRIMARY KEY, account_id INTEGER, company TEXT, status INTEGER DEFAULT 1, deleted INTEGER DEFAULT 0)');
        $db->statement('CREATE TABLE ccact_did_numbers_entries (id INTEGER PRIMARY KEY AUTOINCREMENT, did_id INTEGER, number TEXT)');
        $db->statement('CREATE TABLE ccact_calltypes (id INTEGER PRIMARY KEY, account_id INTEGER, did_id INTEGER, title TEXT, deleted INTEGER DEFAULT 0)');
        $db->statement('CREATE TABLE ccact_employees (id INTEGER PRIMARY KEY, account_id INTEGER, did_id INTEGER, name TEXT, deleted INTEGER DEFAULT 0)');
        $db->statement('CREATE TABLE ccact_employees_contacts (id INTEGER PRIMARY KEY, account_id INTEGER, did_id INTEGER, employee_id INTEGER, contact TEXT, label TEXT)');
        $db->statement('CREATE TABLE vcc_minders.message_minders (id INTEGER PRIMARY KEY AUTOINCREMENT, account INTEGER, did INTEGER, callType INTEGER, contact INTEGER, minutes INTEGER, modified TEXT)');

        return new self($db);
    }

    public function account(int $id, string $number, string $name, int $deleted = 0): self
    {
        $this->db->table('ccact_accounts')->insert(['id' => $id, 'account_num' => $number, 'account_name' => $name, 'deleted' => $deleted]);

        return $this;
    }

    public function did(int $id, int $accountId, string $company, string $number, int $status = 1, int $deleted = 0): self
    {
        $this->db->table('ccact_did_numbers')->insert(['id' => $id, 'account_id' => $accountId, 'company' => $company, 'status' => $status, 'deleted' => $deleted]);
        $this->db->table('ccact_did_numbers_entries')->insert(['did_id' => $id, 'number' => $number]);

        return $this;
    }

    public function callType(int $id, int $didId, string $title, int $deleted = 0): self
    {
        $this->db->table('ccact_calltypes')->insert(['id' => $id, 'did_id' => $didId, 'title' => $title, 'deleted' => $deleted]);

        return $this;
    }

    public function contact(int $id, int $didId, string $employee, string $label, string $contact, int $employeeId = 0): self
    {
        $employeeId = $employeeId ?: $id * 10;
        $this->db->table('ccact_employees')->insertOrIgnore(['id' => $employeeId, 'did_id' => $didId, 'name' => $employee]);
        $this->db->table('ccact_employees_contacts')->insert(['id' => $id, 'did_id' => $didId, 'employee_id' => $employeeId, 'label' => $label, 'contact' => $contact]);

        return $this;
    }

    public function minder(int $accountId, int $didId, int $callTypeId, int $contactId, int $minutes): int
    {
        return (int) $this->db->table('vcc_minders.message_minders')->insertGetId(['account' => $accountId, 'did' => $didId, 'callType' => $callTypeId, 'contact' => $contactId, 'minutes' => $minutes]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function minders(): array
    {
        return array_map(static fn(mixed $row): array => (array) $row, $this->db->table('vcc_minders.message_minders')->orderBy('id')->get()->all());
    }

    public static function system(): void
    {
        config(['database.connections.minders' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false]]);
        DB::purge('minders');

        DB::connection('minders')->statement('CREATE TABLE system_minders (id INTEGER PRIMARY KEY AUTOINCREMENT, site INTEGER, name TEXT, did TEXT,
            announcement TEXT, startDate TEXT, endDate TEXT, nextDate TEXT, minderType INTEGER, mon INTEGER, tue INTEGER, wed INTEGER,
            thu INTEGER, fri INTEGER, sat INTEGER, sun INTEGER, active INTEGER, modified TEXT, repeatHours INTEGER, acct INTEGER,
            email TEXT, nextStartDate TEXT)');
    }
}
