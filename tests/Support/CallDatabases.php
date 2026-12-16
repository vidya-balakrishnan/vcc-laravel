<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;

/**
 * The replicated call-center databases of one site (savcc call_data, Motion recordings,
 * OpenAnswer), built as attached in-memory SQLite databases under their real names so
 * the production queries run unchanged in tests.
 */
final class CallDatabases
{
    public const string SAVCC = 'an062savcc2';

    public const string MOTION = 'an062motion';

    public const string OA = 'an062oa';

    private int $nextId = 1;

    private function __construct(private readonly ConnectionInterface $db) {}

    public static function create(): self
    {
        config(['database.connections.replication' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false]]);
        DB::purge('replication');
        $db = DB::connection('replication');

        foreach ([self::SAVCC, self::MOTION, self::OA] as $name) {
            $db->statement("ATTACH DATABASE ':memory:' AS {$name}");
        }

        $db->statement('CREATE TABLE ' . self::SAVCC . '.call_data (SourceCallID TEXT, ParentCallID TEXT, ClientID TEXT, ClientName TEXT,
            AgentName TEXT, DID TEXT, DOD TEXT, ANI TEXT, CallStartTime TEXT, CallEndTime TEXT, CallType TEXT,
            TalkTime INTEGER DEFAULT 0, PatchTime INTEGER DEFAULT 0, Patched TEXT DEFAULT \'N\')');
        $db->statement('CREATE TABLE ' . self::SAVCC . '.call_segments (parent_uid TEXT, related_uid TEXT, recording_uid TEXT,
            agent TEXT, start_time TEXT, end_time TEXT, segment_type TEXT)');
        $db->statement('CREATE TABLE ' . self::MOTION . '.voice_recordings (id INTEGER PRIMARY KEY, uniqueid TEXT, value TEXT)');
        $db->statement('CREATE TABLE ' . self::OA . '.ccact_accounts (id INTEGER PRIMARY KEY, account_num TEXT, account_name TEXT)');
        $db->statement('CREATE TABLE ' . self::OA . '.ccact_users (id INTEGER PRIMARY KEY, username TEXT)');
        $db->statement('CREATE TABLE ' . self::OA . '.ccact_call_logs (id INTEGER PRIMARY KEY, unique_id TEXT, account_id INTEGER,
            user_id INTEGER, did_number TEXT, start_time TEXT, end_time TEXT)');
        $db->statement('CREATE TABLE ' . self::OA . '.ccact_messages (id INTEGER PRIMARY KEY, call_id INTEGER, created TEXT, calltype TEXT)');

        return new self($db);
    }

    /**
     * @return array<string, mixed>
     */
    public static function siteColumns(): array
    {
        return [
            'savccReplicationDatabase' => self::SAVCC,
            'xcallyReplicationDatabase' => self::MOTION,
            'oaReplicationDatabase' => self::OA,
            'tz' => 'US/Eastern',
        ];
    }

    /**
     * A call in call_data. Defaults: inbound, answered, account 1001, ended 1 hour ago.
     *
     * @param  array<string, mixed>  $columns
     */
    public function call(string $id, array $columns = []): self
    {
        $end = now('America/New_York')->subHour();

        $this->db->table(self::SAVCC . '.call_data')->insert([
            'SourceCallID' => $id,
            'ParentCallID' => null,
            'ClientID' => '1001',
            'ClientName' => 'Acme Plumbing',
            'AgentName' => 'jdoe',
            'DID' => '8005550100',
            'DOD' => '',
            'ANI' => '4045550111',
            'CallStartTime' => $end->copy()->subMinutes(3)->format('Y-m-d H:i:s'),
            'CallEndTime' => $end->format('Y-m-d H:i:s'),
            'CallType' => 'I',
            'TalkTime' => 150,
            'PatchTime' => 0,
            'Patched' => 'N',
            ...$columns,
        ]);

        return $this;
    }

    public function recording(string $callId, string $path): self
    {
        $this->db->table(self::MOTION . '.voice_recordings')->insert(['uniqueid' => $callId, 'value' => $path]);

        return $this;
    }

    /**
     * @param  array<string, mixed>  $columns
     */
    public function segment(string $parentId, string $type, string $start, ?string $end, array $columns = []): self
    {
        $this->db->table(self::SAVCC . '.call_segments')->insert([
            'parent_uid' => $parentId,
            'related_uid' => $parentId,
            'recording_uid' => null,
            'agent' => 'jdoe',
            'start_time' => $start,
            'end_time' => $end,
            'segment_type' => $type,
            ...$columns,
        ]);

        return $this;
    }

    public function account(int $id, string $number, string $name): self
    {
        $this->db->table(self::OA . '.ccact_accounts')->insert(['id' => $id, 'account_num' => $number, 'account_name' => $name]);

        return $this;
    }

    /**
     * An OpenAnswer call log with a message; returns the message id.
     *
     * @param  array<string, mixed>  $columns
     */
    public function message(string $uniqueId, int $accountId, array $columns = []): int
    {
        $end = now('America/New_York')->subHours(2);
        $callId = $this->nextId++;

        $this->db->table(self::OA . '.ccact_users')->insertOrIgnore(['id' => 7, 'username' => 'operator1']);
        $this->db->table(self::OA . '.ccact_call_logs')->insert([
            'id' => $callId,
            'unique_id' => $uniqueId,
            'account_id' => $accountId,
            'user_id' => 7,
            'did_number' => '8005550199',
            'start_time' => $end->copy()->subMinutes(2)->format('Y-m-d H:i:s'),
            'end_time' => $end->format('Y-m-d H:i:s'),
            ...$columns,
        ]);

        return (int) $this->db->table(self::OA . '.ccact_messages')->insertGetId(['call_id' => $callId, 'created' => $end->format('Y-m-d H:i:s'), 'calltype' => 'Service request']);
    }
}
