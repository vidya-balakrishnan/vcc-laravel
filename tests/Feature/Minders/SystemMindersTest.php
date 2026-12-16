<?php

declare(strict_types=1);

use App\Models\Site;
use App\Models\SystemMinder;
use App\Models\User;
use Illuminate\Support\Carbon;
use Tests\Support\MinderDatabases;

beforeEach(function (): void {
    MinderDatabases::system();
    config(['vcc.minders.write_enabled' => true]);
    Carbon::setTestNow('2026-03-04 15:00:00'); // Wed 10:00 US/Eastern

    $this->site = Site::factory()->create(['tz' => 'US/Eastern']);
    $this->other = Site::factory()->create(['tz' => 'US/Pacific']);
    $this->admin = User::factory()->siteAdmin()->create(['site' => $this->site->id]);

    $this->valid = [
        'name' => 'Shift change',
        'email' => 'leads@example.com; ops@example.com',
        'announcement' => "Please check the queue.\nThanks!",
        'start' => '2026-03-02T09:00',
        'end' => '',
        'frequency' => 3,
        'repeat_hours' => '',
        'days' => ['mon', 'tue', 'wed', 'thu', 'fri'],
        'active' => '1',
    ];
});

afterEach(fn() => Carbon::setTestNow());

describe('access (.NET Minders/System)', function (): void {
    it('is for Site Admins and System Admins only', function (): void {
        $client = User::factory()->create(['site' => $this->site->id]);

        $this->actingAs($client)->get('/minders/system')->assertForbidden();
        $this->actingAs($client)->post('/minders/system', $this->valid)->assertForbidden();
        $this->actingAs($this->admin)->get('/minders/system')->assertOk();
    });

    it('shows Minders in the navigation to admins', function (): void {
        $this->actingAs($this->admin)->get('/dashboard')->assertSee('href="' . url('/minders') . '"', false);
    });
});

describe('listing', function (): void {
    it('lists the current site\'s minders with the next run in the site time zone', function (): void {
        SystemMinder::query()->create(['site' => $this->site->id, 'name' => 'Morning check', 'email' => 'a@example.com', 'minderType' => 3, 'active' => true, 'nextDate' => '2026-03-05 14:00:00']);
        SystemMinder::query()->create(['site' => $this->site->id, 'name' => 'Paused one', 'email' => 'b@example.com', 'minderType' => 1, 'active' => false, 'nextDate' => '2026-03-05 14:00:00']);
        SystemMinder::query()->create(['site' => $this->other->id, 'name' => 'Other site', 'email' => 'c@example.com', 'minderType' => 1, 'active' => true]);

        $this->actingAs($this->admin)->get('/minders/system')->assertOk()
            ->assertSeeInOrder(['Morning check', 'Mar 5, 2026 9:00 AM', 'Paused one', 'Disabled'])
            ->assertDontSee('Other site');
    });
});

describe('saving (.NET saveSysMinder)', function (): void {
    it('creates a minder with UTC times and its next run', function (): void {
        $this->actingAs($this->admin)->post('/minders/system', $this->valid)->assertRedirect('/minders/system');

        $minder = SystemMinder::query()->sole();

        expect($minder)
            ->site->toBe($this->site->id)
            ->name->toBe('Shift change')
            ->email->toBe('leads@example.com,ops@example.com')
            ->announcement->toBe("Please check the queue.\nThanks!")
            ->minderType->toBe(3)
            ->repeatHours->toBe(0)
            ->active->toBeTrue()
            ->mon->toBeTrue()->sat->toBeFalse()->sun->toBeFalse()
            ->and($minder->startDate?->format('Y-m-d H:i'))->toBe('2026-03-02 14:00')
            ->and($minder->endDate)->toBeNull()
            ->and($minder->nextDate?->format('Y-m-d H:i'))->toBe('2026-03-05 14:00'); // Thu 09:00 EST
    });

    it('validates like the .NET form', function (array $change, string $field): void {
        $this->actingAs($this->admin)->post('/minders/system', [...$this->valid, ...$change])->assertSessionHasErrors($field);
    })->with([
        'no name' => [['name' => ''], 'name'],
        'bad email' => [['email' => 'leads@example.com, nope'], 'email'],
        'no message' => [['announcement' => ''], 'announcement'],
        'no start' => [['start' => ''], 'start'],
        'no frequency' => [['frequency' => ''], 'frequency'],
        'hourly without hours' => [['frequency' => 2, 'repeat_hours' => ''], 'repeat_hours'],
        'hourly over 24 hours' => [['frequency' => 2, 'repeat_hours' => 25], 'repeat_hours'],
        'daily without days' => [['days' => []], 'days'],
        'end before start' => [['end' => '2026-03-01T09:00'], 'end'],
    ]);

    it('rejects a duplicate name at the same site', function (): void {
        SystemMinder::query()->create(['site' => $this->site->id, 'name' => 'Shift change', 'minderType' => 1, 'active' => true]);

        $this->actingAs($this->admin)->post('/minders/system', $this->valid)->assertSessionHasErrors('name');
    });

    it('updates a minder but keeps its name, as .NET does', function (): void {
        $minder = SystemMinder::query()->create(['site' => $this->site->id, 'name' => 'Shift change', 'minderType' => 1, 'active' => true]);

        $this->actingAs($this->admin)->put("/minders/system/{$minder->id}", [...$this->valid, 'name' => 'Renamed', 'frequency' => 2, 'repeat_hours' => 4])
            ->assertRedirect('/minders/system');

        expect($minder->fresh())->name->toBe('Shift change')->minderType->toBe(2)->repeatHours->toBe(4)
            ->and($minder->fresh()->nextDate?->format('Y-m-d H:i'))->toBe('2026-03-04 15:00'); // 10:00 EST, inside 09:00 + 4h
    });

    it('keeps the next run of a minder that is switched off, as .NET does', function (): void {
        $minder = SystemMinder::query()->create(['site' => $this->site->id, 'name' => 'Shift change', 'minderType' => 3, 'active' => true, 'nextDate' => '2026-04-01 13:00:00']);

        $this->actingAs($this->admin)->put("/minders/system/{$minder->id}", [...$this->valid, 'active' => '0']);

        expect($minder->fresh())->active->toBeFalse()
            ->and($minder->fresh()->nextDate?->format('Y-m-d H:i'))->toBe('2026-04-01 13:00');
    });

    it('deletes a minder', function (): void {
        $minder = SystemMinder::query()->create(['site' => $this->site->id, 'name' => 'Old', 'minderType' => 1, 'active' => true]);

        $this->actingAs($this->admin)->delete("/minders/system/{$minder->id}")->assertRedirect('/minders/system');

        expect(SystemMinder::query()->count())->toBe(0);
    });

    it('only touches minders of the current site (.NET accepted any id)', function (): void {
        $minder = SystemMinder::query()->create(['site' => $this->other->id, 'name' => 'Other', 'minderType' => 1, 'active' => true]);

        $this->actingAs($this->admin)->get("/minders/system/{$minder->id}/edit")->assertNotFound();
        $this->actingAs($this->admin)->put("/minders/system/{$minder->id}", $this->valid)->assertNotFound();
        $this->actingAs($this->admin)->delete("/minders/system/{$minder->id}")->assertNotFound();
        expect(SystemMinder::query()->count())->toBe(1);
    });
});

describe('read-only mode (MINDERS_WRITE_ENABLED)', function (): void {
    it('blocks saving and deleting and says why', function (): void {
        config(['vcc.minders.write_enabled' => false]);
        $minder = SystemMinder::query()->create(['site' => $this->site->id, 'name' => 'Keep', 'minderType' => 1, 'active' => true]);

        $this->actingAs($this->admin)->get('/minders/system')->assertSee('Minders are read-only on this server');
        $this->actingAs($this->admin)->post('/minders/system', $this->valid)->assertRedirect()->assertSessionHasErrors('minders');
        $this->actingAs($this->admin)->delete("/minders/system/{$minder->id}")->assertSessionHasErrors('minders');

        expect(SystemMinder::query()->count())->toBe(1);
    });
});
