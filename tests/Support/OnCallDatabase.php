<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Infrastructure\Persistence\OpenAnswerDatabase;
use App\Models\Site;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;

/**
 * A site's OpenAnswer on-call tables as an in-memory SQLite database, reached through the
 * same OpenAnswerDatabase code as production. Columns follow the .NET OA model.
 */
final class OnCallDatabase
{
    private function __construct(public readonly ConnectionInterface $db) {}

    public static function for(Site $site): self
    {
        config(['database.connections.oa' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false]]);
        $site->forceFill(['oaDatabase' => ':memory:'])->save();
        DB::purge("oa_site_{$site->id}");

        $db = app(OpenAnswerDatabase::class)->for($site);
        foreach ([
            'CREATE TABLE ccact_accounts (id INTEGER PRIMARY KEY, account_num TEXT, account_name TEXT, deleted INTEGER DEFAULT 0)',
            'CREATE TABLE ccact_did_numbers (id INTEGER PRIMARY KEY, account_id INTEGER, company TEXT, status INTEGER DEFAULT 1, deleted INTEGER DEFAULT 0)',
            'CREATE TABLE ccact_did_numbers_entries (id INTEGER PRIMARY KEY AUTOINCREMENT, did_id INTEGER, number TEXT)',
            'CREATE TABLE ccact_employees (id INTEGER PRIMARY KEY AUTOINCREMENT, account_id INTEGER NOT NULL, did_id INTEGER NOT NULL, sort INTEGER, name TEXT, title TEXT,
                gender INTEGER, hide_hold INTEGER NOT NULL, hide_unsure INTEGER NOT NULL, special_instructions TEXT, deleted INTEGER, deleted_ts TEXT, legacy INTEGER NOT NULL)',
            'CREATE TABLE ccact_employees_contacts (id INTEGER PRIMARY KEY AUTOINCREMENT, sort INTEGER, account_id INTEGER NOT NULL, did_id INTEGER NOT NULL, employee_id INTEGER NOT NULL,
                contact TEXT NOT NULL, contact_type INTEGER NOT NULL, "primary" INTEGER NOT NULL, visible INTEGER NOT NULL, label TEXT, options TEXT, flag INTEGER NOT NULL,
                ext TEXT, carrier TEXT, carrier_id INTEGER, legacy INTEGER NOT NULL)',
            'CREATE TABLE ccact_sms_carriers (id INTEGER PRIMARY KEY, name TEXT NOT NULL, addr TEXT NOT NULL, rank INTEGER DEFAULT 0, prefix TEXT)',
            'CREATE TABLE ccact_call_lists (id INTEGER PRIMARY KEY AUTOINCREMENT, account_id INTEGER NOT NULL, did_id INTEGER NOT NULL, title TEXT, hide_from_operator INTEGER NOT NULL,
                created TEXT, updated TEXT, deleted INTEGER NOT NULL, deleted_ts TEXT, inactive INTEGER NOT NULL, legacy INTEGER)',
            'CREATE TABLE ccact_call_lists_schedules (id INTEGER PRIMARY KEY AUTOINCREMENT, did_id INTEGER NOT NULL, call_list_id INTEGER NOT NULL, notes TEXT, start_date TEXT, end_date TEXT,
                start_day INTEGER, end_day INTEGER, start_time TEXT, end_time TEXT, instructions TEXT, active INTEGER, check_days INTEGER, mon INTEGER, tue INTEGER, wed INTEGER,
                thu INTEGER, fri INTEGER, sat INTEGER, sun INTEGER, list_type TEXT, employee_ids TEXT, effective_date TEXT, created INTEGER NOT NULL, deleted INTEGER NOT NULL,
                deleted_ts TEXT NOT NULL, legacy INTEGER, legacy_list TEXT)',
            'CREATE TABLE ccact_accounts_edits (id INTEGER PRIMARY KEY AUTOINCREMENT, account_id INTEGER NOT NULL, did_id INTEGER, employee_id INTEGER, contact_id INTEGER, schedule_id INTEGER,
                calltype_id INTEGER, call_list_id INTEGER, file_id INTEGER, note_id INTEGER, messages_summary_id INTEGER NOT NULL, created TEXT NOT NULL, user_id INTEGER NOT NULL,
                user_username TEXT NOT NULL, description TEXT NOT NULL, old_values TEXT, new_values TEXT, change_type TEXT NOT NULL, section TEXT NOT NULL)',
        ] as $sql) {
            $db->statement($sql);
        }

        return new self($db);
    }

    public function account(int $id, string $number, string $name, int $deleted = 0): self
    {
        $this->db->table('ccact_accounts')->insert(['id' => $id, 'account_num' => $number, 'account_name' => $name, 'deleted' => $deleted]);

        return $this;
    }

    public function did(int $id, int $accountId, string $company, string $number): self
    {
        $this->db->table('ccact_did_numbers')->insert(['id' => $id, 'account_id' => $accountId, 'company' => $company]);
        $this->db->table('ccact_did_numbers_entries')->insert(['did_id' => $id, 'number' => $number]);

        return $this;
    }

    public function carrier(int $id, string $name, string $address): self
    {
        $this->db->table('ccact_sms_carriers')->insert(['id' => $id, 'name' => $name, 'addr' => $address]);

        return $this;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function employee(int $id, int $didId, string $name, array $values = []): self
    {
        $accountId = (int) $this->db->table('ccact_did_numbers')->where('id', $didId)->value('account_id');
        $this->db->table('ccact_employees')->insert([
            'id' => $id, 'account_id' => $accountId, 'did_id' => $didId, 'name' => $name, 'sort' => 0, 'gender' => 0,
            'hide_hold' => 0, 'hide_unsure' => 0, 'deleted' => 0, 'legacy' => 0, ...$values,
        ]);

        return $this;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function contact(int $id, int $employeeId, int $type, string $label, string $contact, array $values = []): self
    {
        $didId = (int) $this->db->table('ccact_employees')->where('id', $employeeId)->value('did_id');
        $this->db->table('ccact_employees_contacts')->insert([
            'id' => $id, 'account_id' => 0, 'did_id' => $didId, 'employee_id' => $employeeId, 'contact' => $contact, 'contact_type' => $type,
            'label' => $label, 'primary' => 0, 'visible' => 1, 'flag' => 0, 'legacy' => 0, 'sort' => $id, ...$values,
        ]);

        return $this;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function callList(int $id, int $didId, string $title, array $values = []): self
    {
        $accountId = (int) $this->db->table('ccact_did_numbers')->where('id', $didId)->value('account_id');
        $this->db->table('ccact_call_lists')->insert(['id' => $id, 'account_id' => $accountId, 'did_id' => $didId, 'title' => $title, 'hide_from_operator' => 0, 'deleted' => 0, 'inactive' => 0, ...$values]);

        return $this;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function schedule(int $id, int $listId, string $type, string $employeeIds, array $values = []): self
    {
        $didId = (int) $this->db->table('ccact_call_lists')->where('id', $listId)->value('did_id');
        $this->db->table('ccact_call_lists_schedules')->insert([
            'id' => $id, 'did_id' => $didId, 'call_list_id' => $listId, 'list_type' => $type, 'employee_ids' => $employeeIds,
            'created' => 0, 'deleted' => 0, 'deleted_ts' => '0001-01-01 00:00:00', ...$values,
        ]);

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function row(string $table, int $id): array
    {
        return (array) $this->db->table($table)->where('id', $id)->first();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function rows(string $table): array
    {
        return array_map(static fn(mixed $row): array => (array) $row, $this->db->table($table)->orderBy('id')->get()->all());
    }
}
