<?php

declare(strict_types=1);

use App\Application\Contracts\CallMessages;
use App\Application\DTOs\Calls\CallMessage;
use App\Models\CallComment;
use App\Models\Site;
use App\Models\SurveyDid;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Tests\Support\CallDatabases;
use Tests\Support\FakeCallMessages;

beforeEach(function (): void {
    $this->calls = CallDatabases::create();
    $this->site = Site::factory()->create([...CallDatabases::siteColumns(), 'siteNum' => '062', 'siteName' => 'Atlanta', 'xcallyURL' => 'https://xc1.example.test/', 'xcallyURL2' => 'https://xc2.example.test/']);
    $this->messages = new FakeCallMessages();
    $this->app->instance(CallMessages::class, $this->messages);

    $this->admin = User::factory()->siteAdmin()->create(['site' => $this->site->id]);
    $this->client = User::factory()->create(['site' => $this->site->id, 'account' => '1001', 'callLogs' => true]);

    $this->calls->call('mine.1', ['ClientID' => '1001', 'ClientName' => 'Acme Plumbing', 'AgentName' => 'jdoe'])
        ->call('theirs.1', ['ClientID' => '2002', 'ClientName' => 'Other Co']);
    $this->siteAccounts->withAccount($this->site, '1001', 'Acme Plumbing')->withAccount($this->site, '2002', 'Other Co');
});

describe('access (.NET CallsController.Index)', function (): void {
    it('requires a login', function (): void {
        $this->get('/calls')->assertRedirect('/login');
    });

    it('requires the "Call logs" permission for clients', function (): void {
        $this->client->update(['callLogs' => false]);

        $this->actingAs($this->client)->get('/calls')->assertForbidden();
    });

    it('shows Calls in the navigation only to accounts that can use it', function (): void {
        $this->actingAs($this->admin)->get('/dashboard')->assertSee('href="' . url('/calls') . '"', false);

        $this->client->update(['callLogs' => false]);
        $this->actingAs($this->client)->get('/dashboard')->assertDontSee('href="' . url('/calls') . '"', false);
    });
});

describe('the call list', function (): void {
    it('shows admins every account at the site, with account and agent columns', function (): void {
        $this->actingAs($this->admin)->get('/calls')->assertOk()
            ->assertSee('mine.1')->assertSee('theirs.1')->assertSee('Acme Plumbing')->assertSee('jdoe')
            ->assertSeeText('2 calls');
    });

    it('lets admins narrow to one account', function (): void {
        $this->actingAs($this->admin)->get('/calls?account=2002')->assertOk()
            ->assertSee('theirs.1')->assertDontSee('mine.1');
    });

    it('shows clients only their own accounts, even when the URL asks for another (.NET trusted acct)', function (): void {
        $this->actingAs($this->client)->get('/calls?account=2002')->assertOk()
            ->assertSee('mine.1')->assertDontSee('theirs.1')
            ->assertDontSee('<th scope="col">Account</th>', false);
    });

    it('hides the agent column from clients without the Agents permission', function (): void {
        $this->actingAs($this->client)->get('/calls')->assertDontSee('jdoe');

        $this->client->update(['agents' => true]);
        $this->actingAs($this->client)->get('/calls')->assertSee('jdoe');
    });

    it('shows times in the chosen time zone', function (): void {
        Site::factory()->create(['tz' => 'US/Pacific']);
        $this->calls->call('timed', ['CallStartTime' => '2026-03-02 12:00:00', 'CallEndTime' => '2026-03-02 12:05:00']);

        $this->actingAs($this->admin)->get('/calls?search=timed')->assertSeeText('Mar 2, 2026 12:00:00 PM')->assertSeeText('Ended 12:05:00 PM');
        $this->actingAs($this->admin)->get('/calls?search=timed&tz=US/Pacific')->assertSeeText('Mar 2, 2026 9:00:00 AM')->assertSeeText('Ended 9:05:00 AM')->assertSee('US/Pacific (UTC-08:00)');
    });

    it('filters by a date range in the chosen time zone', function (): void {
        Site::factory()->create(['tz' => 'US/Pacific']);
        $this->calls->call('morning', ['CallStartTime' => '2026-03-02 12:00:00', 'CallEndTime' => '2026-03-02 12:05:00']);

        $this->actingAs($this->admin)->get('/calls?from=2026-03-02T09:00&to=2026-03-02T09:10&tz=US/Pacific')->assertSee('morning');
        $this->actingAs($this->admin)->get('/calls?from=2026-03-02T09:00&to=2026-03-02T09:10')->assertDontSee('morning');
    });

    it('pages through results', function (): void {
        foreach (range(1, 12) as $n) {
            $this->calls->call("bulk.{$n}", ['CallEndTime' => now('America/New_York')->subMinutes(90 + $n)->format('Y-m-d H:i:s')]);
        }

        $this->actingAs($this->admin)->get('/calls?per_page=10&page=2')->assertOk()
            ->assertSeeText('11–14 of 14')->assertSee('bulk.12')->assertDontSee('bulk.3<', false);
    });

    it('validates the filters', function (): void {
        $this->actingAs($this->admin)->get('/calls?per_page=9999&from=yesterday')->assertSessionHasErrors(['per_page', 'from']);
    });

    it('shows a friendly message when the call database is down', function (): void {
        $this->site->update(['savccReplicationDatabase' => 'missing_db']);

        $this->actingAs($this->admin)->get('/calls')->assertOk()->assertSee('Call data is unavailable right now');
    });

    it('stops after the first failure instead of retrying an unreachable server', function (): void {
        $this->site->update(['savccReplicationDatabase' => 'missing_db']);

        $this->actingAs($this->client)->get('/calls')->assertOk()
            ->assertSee('Call data is unavailable right now');

        expect($this->siteAccounts->lookups)->toBe(0);
    });

    it('marks survey transfers and calls with comments', function (): void {
        SurveyDid::query()->create(['siteNum' => '062', 'did' => '8005559999']);
        $this->calls->call('xfer', ['Patched' => 'Y'])->call('xfer-leg', ['ParentCallID' => 'xfer', 'DOD' => '8005559999']);
        CallComment::query()->create(['vcc_unique_id' => 'mine.1', 'comment' => 'Called back', 'site' => $this->site->id, 'updated_by' => 'x']);

        $this->actingAs($this->admin)->get('/calls')->assertSee('Survey Xfer')->assertSee('Edit comment');
    });
});

describe('call details', function (): void {
    it('lists transferred legs, only for the calling account', function (): void {
        $this->calls->call('parent', ['ClientID' => '1001', 'Patched' => 'Y'])->call('leg.1', ['ParentCallID' => 'parent', 'DOD' => '5551234']);

        $this->actingAs($this->client)->get('/calls/parent/children')->assertOk()->assertSee('leg.1')->assertSee('5551234');
        $this->actingAs($this->client)->get('/calls/theirs.1/children')->assertNotFound();
    });

    it('shows segment logs to admins and clients with the permission', function (): void {
        $this->site->forceFill(['hasSegmentLog' => true])->save();
        $this->calls->segment('mine.1', 'I', '2026-03-01 10:00:00', '2026-03-01 10:01:00');

        $this->actingAs($this->admin)->get('/calls/mine.1/segments')->assertOk()->assertSee('Inbound');
        $this->actingAs($this->client)->get('/calls/mine.1/segments')->assertForbidden();

        $this->client->update(['segmentLog' => true]);
        $this->actingAs($this->client)->get('/calls/mine.1/segments')->assertOk();
    });

    it('shows an OpenAnswer message only to its account', function (): void {
        $this->messages->add(new CallMessage(41, '1001', 5, new DateTimeImmutable('2026-03-01 10:00:00'), 'Service request', [['time' => new DateTimeImmutable('2026-03-01 10:05:00'), 'name' => 'Pat', 'contact' => 'Email']], [['caption' => 'Caller name', 'value' => '<b>Sam</b>']]))
            ->add(new CallMessage(42, '2002', 6, null, 'Other', [], []));

        $this->actingAs($this->client)->get('/calls/messages/41')->assertOk()
            ->assertSee('Service request')->assertSee('Caller name')->assertSee('&lt;b&gt;Sam&lt;/b&gt;', false)->assertSee('Pat');
        $this->actingAs($this->client)->get('/calls/messages/42')->assertNotFound();
        $this->actingAs($this->client)->get('/calls/messages/99')->assertNotFound();
    });

    it('explains when the OpenAnswer server cannot be read', function (): void {
        $this->messages->unavailable();

        $this->actingAs($this->client)->get('/calls/messages/41', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertStatus(503)->assertSee('could not be loaded from OpenAnswer');
    });
});

describe('Call Scripter fields (.NET ViewCSData)', function (): void {
    it('shows the script icon only on calls that have script data', function (): void {
        $this->scripts->add('mine.1', ['Caller name' => 'Sam']);

        $this->actingAs($this->admin)->get('/calls')->assertOk()
            ->assertSee(route('calls.script', 'mine.1'), false)
            ->assertDontSee(route('calls.script', 'theirs.1'), false);
    });

    it('checks only the calls on the page, not manual entries', function (): void {
        $this->actingAs($this->admin)->get('/calls');

        expect($this->scripts->checked)->toBe([['mine.1', 'theirs.1']]);
    });

    it('shows the script fields of a call, escaped, to its account only (.NET had no checks)', function (): void {
        $this->scripts->add('mine.1', ['Caller name' => '<b>Sam</b>', 'Reason' => 'Leak'])->add('theirs.1', ['Secret' => 'x']);

        $this->actingAs($this->client)->get('/calls/mine.1/script')->assertOk()
            ->assertSee('Caller name')->assertSee('&lt;b&gt;Sam&lt;/b&gt;', false)->assertSee('Leak');
        $this->actingAs($this->client)->get('/calls/theirs.1/script')->assertNotFound();
    });

    it('explains when Call Scripter cannot be reached', function (): void {
        $this->scripts->unavailable();

        $this->actingAs($this->admin)->get('/calls')->assertOk()->assertDontSee(route('calls.script', 'mine.1'), false);
        $this->actingAs($this->admin)->get('/calls/mine.1/script', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertStatus(503)->assertSee('Call Scripter is not available right now');
    });
});

describe('comments (.NET GetComment / SaveComment)', function (): void {
    it('adds, edits and clears a comment', function (): void {
        $this->actingAs($this->client)->put('/calls/mine.1/comment', ['comment' => '  Called back  '])->assertRedirect();

        $comment = CallComment::query()->sole();
        expect($comment)->comment->toBe('Called back')->updated_by->toBe($this->client->username)->site->toBe($this->site->id);

        $this->actingAs($this->client)->get('/calls/mine.1/comment/edit')->assertOk()->assertSee('Called back');

        $this->actingAs($this->client)->put('/calls/mine.1/comment', ['comment' => ''])->assertRedirect();
        expect($comment->fresh()->comment)->toBe('');
    });

    it('does not store an empty new comment', function (): void {
        $this->actingAs($this->client)->put('/calls/mine.1/comment', ['comment' => ' '])->assertRedirect();

        expect(CallComment::query()->count())->toBe(0);
    });

    it('refuses calls of other accounts', function (): void {
        $this->actingAs($this->client)->put('/calls/theirs.1/comment', ['comment' => 'x'])->assertNotFound();
        $this->actingAs($this->client)->get('/calls/theirs.1/comment/edit')->assertNotFound();
    });
});

describe('recordings', function (): void {
    beforeEach(function (): void {
        $this->calls->recording('mine.1', '/var/spool/asterisk/monitor/mine.1.wav')->recording('theirs.1', '/var/spool/asterisk/monitor/theirs.1.wav');
        $this->client->update(['recordings' => true]);
    });

    it('streams the recording from the XCally server', function (): void {
        Http::fake(['xc1.example.test/files/monitor/mine.1.wav' => Http::response('RIFFdata', 200, ['Content-Type' => 'audio/x-wav', 'Content-Length' => '8'])]);

        $response = $this->actingAs($this->client)->get('/calls/mine.1/recording');

        $response->assertOk()->assertHeader('Content-Type', 'audio/x-wav');
        expect($response->streamedContent())->toBe('RIFFdata');
    });

    it('falls back to the alternate URL and supports downloads and seeking', function (): void {
        Http::fake([
            'xc1.example.test/*' => Http::response('', 404),
            'xc2.example.test/files/monitor/mine.1.wav' => Http::response('DATA', 206, ['Content-Range' => 'bytes 4-7/8']),
        ]);

        $response = $this->actingAs($this->client)->withHeader('Range', 'bytes=4-')->get('/calls/mine.1/recording?download=1');

        $response->assertStatus(206)->assertHeader('Content-Range', 'bytes 4-7/8')
            ->assertHeader('Content-Disposition', 'attachment; filename=mine.1.wav');
        Http::assertSent(fn($request) => $request->hasHeader('Range', 'bytes=4-'));
    });

    it('needs the Recordings permission and the calling account (.NET served any recording id)', function (): void {
        Http::fake();

        $this->actingAs($this->client)->get('/calls/theirs.1/recording')->assertNotFound();

        $this->client->update(['recordings' => false]);
        $this->actingAs($this->client)->get('/calls/mine.1/recording')->assertForbidden();
        Http::assertNothingSent();
    });

    it('streams segment recordings that belong to the call', function (): void {
        $this->site->forceFill(['hasSegmentLog' => true])->save();
        $this->calls->segment('mine.1', 'O', '2026-03-01 10:00:00', '2026-03-01 10:01:00', ['recording_uid' => 'seg-7']);
        Http::fake(['xc1.example.test/files/monitor/seg-7.wav' => Http::response('SEG', 200)]);

        expect($this->actingAs($this->admin)->get('/calls/mine.1/segments/seg-7/recording')->streamedContent())->toBe('SEG');
        $this->actingAs($this->admin)->get('/calls/mine.1/segments/other/recording')->assertNotFound();
    });

    it('explains when no server has the file', function (): void {
        Http::fake(['*' => Http::response('', 404)]);

        $this->actingAs($this->client)->get('/calls/mine.1/recording')->assertNotFound()->assertSee('recording is not available');
    });
});
