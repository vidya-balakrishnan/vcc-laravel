<?php

declare(strict_types=1);

use App\Application\Contracts\CallLog;
use App\Application\DTOs\Calls\CallRecord;
use App\Application\DTOs\Calls\CallSearch;
use App\Domain\Calls\CallKind;
use App\Domain\Calls\TimeWindow;
use App\Exceptions\CallLogUnavailableException;
use App\Models\Site;
use Illuminate\Support\Facades\DB;
use Tests\Support\CallDatabases;

beforeEach(function (): void {
    $this->calls = CallDatabases::create();
    $this->site = Site::factory()->create(CallDatabases::siteColumns());
    $this->log = app(CallLog::class);
    $this->ids = fn(CallSearch $search): array => array_map(
        static fn(CallRecord $call): string => $call->displayId,
        $this->log->search($search)->calls,
    );
});

describe('which calls are listed (.NET getCallLogs)', function (): void {
    it('lists answered parent calls newest first', function (): void {
        $this->calls->call('older', ['CallEndTime' => now('America/New_York')->subDays(2)->format('Y-m-d H:i:s')])
            ->call('newer')
            ->call('child-leg', ['ParentCallID' => 'newer'])
            ->call('unanswered', ['TalkTime' => 0, 'PatchTime' => 0])
            ->call('patched-only', ['TalkTime' => 0, 'PatchTime' => 20])
            ->call('no-end', ['CallEndTime' => '0000-00-00 00:00:00']);

        expect(($this->ids)(new CallSearch($this->site, null)))->toBe(['newer', 'patched-only', 'older']);
    });

    it('keeps unanswered calls on "node" databases, as the procedure does', function (): void {
        $this->calls->call('unanswered', ['TalkTime' => 0, 'PatchTime' => 0]);
        DB::connection('replication')->statement("ATTACH DATABASE ':memory:' AS an062node");
        DB::connection('replication')->statement('CREATE TABLE an062node.voice_recordings (id INTEGER PRIMARY KEY, uniqueid TEXT, value TEXT)');

        expect(($this->ids)(new CallSearch($this->site, null)))->toBe([]);

        $this->site->xcallyReplicationDatabase = 'an062node';

        expect(($this->ids)(new CallSearch($this->site, null)))->toBe(['unanswered']);
    });

    it('maps the call columns', function (): void {
        $this->calls->call('abc.1', ['CallType' => 'O', 'DID' => '', 'DOD' => '8885550123', 'AgentName' => 'Twilio', 'TalkTime' => 3725]);

        $call = $this->log->search(new CallSearch($this->site, null))->calls[0];

        expect($call)
            ->callId->toBe('abc.1')
            ->accountNumber->toBe('1001')
            ->accountName->toBe('Acme Plumbing')
            ->agent->toBe('agent')
            ->did->toBe('8885550123')
            ->callerId->toBe('4045550111')
            ->kind->toBe(CallKind::Outbound)
            ->talkTime->toBe('01:02:05')
            ->and($call->durationSeconds())->toBe(180);
    });

    it('shows the last 30 days unless a date range or search is given', function (): void {
        $old = now('America/New_York')->subDays(40)->format('Y-m-d H:i:s');
        $this->calls->call('recent')->call('old-call', ['CallStartTime' => $old, 'CallEndTime' => $old]);

        expect(($this->ids)(new CallSearch($this->site, null)))->toBe(['recent'])
            ->and(($this->ids)(new CallSearch($this->site, null, text: 'old')))->toBe(['old-call']);
    });

    it('filters by a date range that overlaps the call start or end', function (): void {
        $this->calls->call('in-range', ['CallStartTime' => '2026-03-01 09:58:00', 'CallEndTime' => '2026-03-01 10:02:00'])
            ->call('before', ['CallStartTime' => '2026-03-01 08:00:00', 'CallEndTime' => '2026-03-01 08:05:00']);

        $window = new TimeWindow(new DateTimeImmutable('2026-03-01 10:00:00'), new DateTimeImmutable('2026-03-01 23:59:59'));

        expect(($this->ids)(new CallSearch($this->site, null, window: $window)))->toBe(['in-range']);
    });

    it('searches unique id, DID, caller id and agent', function (string $term): void {
        $this->calls->call('1700.55', ['DID' => '8005550100', 'ANI' => '4045550111', 'AgentName' => 'mgarcia'])->call('other', ['DID' => '1', 'ANI' => '2', 'AgentName' => 'x']);

        expect(($this->ids)(new CallSearch($this->site, null, text: $term)))->toBe(['1700.55']);
    })->with(['1700', '55501', '40455', 'garc']);

    it('treats search text literally (the procedure pasted it into SQL)', function (string $term): void {
        $this->calls->call('a1')->call('b2');

        expect(($this->ids)(new CallSearch($this->site, null, text: $term)))->toBe([]);
    })->with(['%', '_', "' OR '1'='1", "x'); DROP TABLE call_data; --"]);

    it('limits the list to the given accounts', function (): void {
        $this->calls->call('mine', ['ClientID' => '1001'])->call('theirs', ['ClientID' => '2002']);

        expect(($this->ids)(new CallSearch($this->site, ['1001'])))->toBe(['mine'])
            ->and(($this->ids)(new CallSearch($this->site, [])))->toBe([]);
    });

    it('adds OpenAnswer manual entries that have a message', function (): void {
        $this->calls->account(5, '1001', 'Acme Plumbing')->account(6, '2002', 'Other');
        $mine = $this->calls->message('ClientGenerated', 5);
        $this->calls->message('TESTCALL', 6);
        $this->calls->call('real-call');

        $calls = $this->log->search(new CallSearch($this->site, ['1001']))->calls;

        expect($calls)->toHaveCount(2)
            ->and($calls[1])->displayId->toBe('Client Generated')->callId->toBeNull()
            ->kind->toBe(CallKind::ManualEntry)->messageId->toBe($mine)->agent->toBe('operator1')->accountName->toBe('Acme Plumbing');
    });

    it('skips OpenAnswer when the site has no OA database', function (): void {
        $this->calls->account(5, '1001', 'Acme')->message('TESTCALL', 5);
        $this->site->oaReplicationDatabase = '';

        expect($this->log->search(new CallSearch($this->site, null))->total)->toBe(0);
    });

    it('pages through calls and manual entries together', function (): void {
        $this->calls->account(5, '1001', 'Acme')->message('TESTCALL', 5);

        foreach (range(1, 4) as $n) {
            $this->calls->call("call-{$n}", ['CallEndTime' => now('America/New_York')->subMinutes(10 * $n)->format('Y-m-d H:i:s')]);
        }

        $page = $this->log->search(new CallSearch($this->site, null, page: 2, perPage: 3));

        expect($page->total)->toBe(5)
            ->and(array_map(fn($call) => $call->displayId, $page->calls))->toBe(['call-4', 'NA']);
    });
});

describe('details shown on each row', function (): void {
    it('flags recordings, segment logs and OpenAnswer messages', function (): void {
        $this->site->hasSegmentLog = true;
        $this->calls->call('with-everything')->call('plain')
            ->recording('with-everything', '/var/spool/asterisk/monitor/with-everything.wav')
            ->segment('with-everything', 'I', '2026-03-01 10:00:00', '2026-03-01 10:01:00')
            ->account(5, '1001', 'Acme');
        $message = $this->calls->message('with-everything', 5);

        [$first, $second] = $this->log->search(new CallSearch($this->site, null))->calls;
        $rich = $first->callId === 'with-everything' ? $first : $second;
        $plain = $first->callId === 'plain' ? $first : $second;

        expect($rich)->hasRecording->toBeTrue()->hasSegments->toBeTrue()->messageId->toBe($message)
            ->and($plain)->hasRecording->toBeFalse()->hasSegments->toBeFalse()->messageId->toBeNull();
    });

    it('marks transfers, and survey transfers when the only child went to a survey DID', function (): void {
        $this->calls->call('to-survey', ['Patched' => 'Y'])->call('survey-leg', ['ParentCallID' => 'to-survey', 'DOD' => '8005559999'])
            ->call('to-agent', ['Patched' => 'Y'])->call('agent-leg', ['ParentCallID' => 'to-agent', 'DOD' => '8005550000']);

        $kinds = [];
        foreach ($this->log->search(new CallSearch($this->site, null, surveyDids: ['8005559999']))->calls as $call) {
            $kinds[$call->callId] = [$call->kind, $call->hasChildren];
        }

        expect($kinds)->toHaveCount(2)
            ->and($kinds['to-survey'])->toBe([CallKind::SurveyTransfer, true])
            ->and($kinds['to-agent'])->toBe([CallKind::Transfer, true]);
    });
});

describe('child calls, segments and recordings', function (): void {
    it('lists the transferred legs of a call', function (): void {
        $this->calls->call('parent', ['Patched' => 'Y'])
            ->call('leg-2', ['ParentCallID' => 'parent', 'DOD' => '222', 'CallEndTime' => '2026-03-01 10:09:00'])
            ->call('leg-1', ['ParentCallID' => 'parent', 'DOD' => '111', 'CallEndTime' => '2026-03-01 10:05:00'])
            ->recording('leg-1', '/var/spool/asterisk/monitor/leg-1.wav');

        $children = $this->log->children($this->site, 'parent');

        expect(array_map(fn($child) => [$child->callId, $child->dod, $child->hasRecording], $children))
            ->toBe([['leg-1', '111', true], ['leg-2', '222', false]]);
    });

    it('names segment types and where a patch starts in the parent recording', function (): void {
        $this->calls->segment('p', 'O', '2026-03-01 10:00:00', '2026-03-01 10:01:00')
            ->segment('p', 'O', '2026-03-01 10:00:30', '2026-03-01 10:02:00', ['recording_uid' => 'rec-9'])
            ->segment('p', 'IT', '2026-03-01 10:01:00', '2026-03-01 10:03:00')
            ->segment('p', 'X', '2026-03-01 10:04:00', null);

        $segments = $this->log->segments($this->site, 'p');

        expect(array_map(fn($s) => [$s->type, $s->recordingId, $s->playFromSecond], $segments))->toBe([
            ['Outbound', null, 0],
            ['Patch', 'rec-9', 30],
            ['Caller Intro/Transfer (Internal)', null, 0],
        ]);
    });

    it('finds the account that owns a call or one of its legs', function (): void {
        $this->calls->call('parent', ['ClientID' => '2002'])->call('leg', ['ParentCallID' => 'parent', 'ClientID' => '']);

        expect($this->log->accountOf($this->site, 'leg'))->toBe('2002')
            ->and($this->log->accountOf($this->site, 'parent'))->toBe('2002')
            ->and($this->log->accountOf($this->site, 'missing'))->toBeNull();
    });

    it('finds a recording file and an OpenAnswer account', function (): void {
        $this->calls->recording('c1', '/var/spool/asterisk/monitor/c1.wav')->account(775, 'E-1', 'Eastern Co');

        expect($this->log->recordingPath($this->site, 'c1'))->toBe('/var/spool/asterisk/monitor/c1.wav')
            ->and($this->log->recordingPath($this->site, 'c2'))->toBeNull()
            ->and($this->log->openAnswerAccount($this->site, 775)?->name)->toBe('Eastern Co');
    });
});

it('refuses database names that are not plain identifiers', function (): void {
    $this->site->savccReplicationDatabase = 'an062savcc2.call_data; --';

    $this->log->search(new CallSearch($this->site, null));
})->throws(CallLogUnavailableException::class);
