<?php

declare(strict_types=1);

use App\Domain\Users\SystemPermission;
use App\Infrastructure\Security\LegacyCipher;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->manager = User::factory()->systemAdmin()->withPermissions(SystemPermission::EditSites)->create(['username' => 'sitemanager']);
});

function validSite(array $overrides = []): array
{
    return [
        'siteNum' => '077',
        'siteName' => 'Phoenix',
        'isMotion' => '0',
        'xcallyReplicationDatabase' => 'an077xcally',
        'xcallyServer' => '10.0.0.7',
        'xcallyDatabase' => 'xcally',
        'xcallyUser' => 'xc_reader',
        'xcallyPass' => 'Xc#Secret1',
        'xcallyURL' => 'https://xcally77.example.com/',
        'xcallyURL2' => 'https://rec77.example.com/',
        'oaReplicationDatabase' => 'an077oa',
        'oaServer' => '10.0.0.8',
        'oaDatabase' => 'an077oa',
        'oaUser' => 'oa_reader',
        'oaPass' => 'Oa#Secret1',
        'savccReplicationDatabase' => 'an077savcc2',
        'slaveName' => 'slave77',
        ...$overrides,
    ];
}

describe('access', function (): void {
    it('requires the Edit Sites permission (the .NET AddSite POST did not check it)', function (): void {
        $other = User::factory()->systemAdmin()->withPermissions(SystemPermission::ManageSystemAdmins)->create();

        $this->actingAs($other)->get('/admin/sites')->assertForbidden();
        $this->actingAs($other)->post('/admin/sites', validSite())->assertForbidden();
        $this->actingAs(User::factory()->siteAdmin()->create(['sites' => true]))->get('/admin/sites')->assertForbidden();
        $this->actingAs($this->manager)->get('/admin/sites')->assertOk();

        expect(Site::query()->count())->toBe(0);
    });
});

describe('listing and viewing', function (): void {
    it('lists sites by number with their user counts in one query', function (): void {
        $atlanta = Site::factory()->create(['siteNum' => '062', 'siteName' => 'Atlanta']);
        Site::factory()->create(['siteNum' => '010', 'siteName' => 'Boston']);
        User::factory()->siteAdmin()->count(2)->create(['site' => $atlanta->id]);
        User::factory()->count(3)->create(['site' => $atlanta->id]);
        $this->actingAs($this->manager);

        DB::enableQueryLog();
        $this->get('/admin/sites')->assertOk()->assertSeeInOrder(['010', 'Boston', '062', 'Atlanta']);

        expect(count(DB::getQueryLog()))->toBeLessThanOrEqual(5);
    });

    it('never shows database passwords', function (): void {
        $cipher = app(LegacyCipher::class);
        $site = Site::factory()->create(['oaPass' => $cipher->encrypt('Oa#Visible1'), 'xcallyPass' => $cipher->encrypt('Xc#Visible1')]);

        $this->actingAs($this->manager)->get("/admin/sites/{$site->id}")->assertOk()->assertDontSee('Oa#Visible1')->assertDontSee('Xc#Visible1');
        $this->actingAs($this->manager)->get("/admin/sites/{$site->id}/edit")->assertOk()->assertDontSee('Oa#Visible1')->assertDontSee('Xc#Visible1');
    });
});

describe('creating', function (): void {
    it('creates an active site with passwords the .NET portal can decrypt', function (): void {
        $this->actingAs($this->manager)->post('/admin/sites', validSite())
            ->assertRedirect()->assertSessionHas('status');

        $site = Site::query()->where('siteNum', '077')->sole();
        $cipher = app(LegacyCipher::class);

        expect($site->siteName)->toBe('Phoenix')
            ->and($site->status)->toBeTrue()
            ->and($site->isMotion)->toBeFalse()
            ->and($cipher->decrypt((string) $site->oaPass))->toBe('Oa#Secret1')
            ->and($cipher->decrypt((string) $site->xcallyPass))->toBe('Xc#Secret1');
    });

    it('re-syncs every System Admin\'s reporting roles so they include the new site', function (): void {
        User::factory()->systemAdmin()->create(['username' => 'otheradmin']);
        User::factory()->systemAdmin()->create(['id' => User::ROOT_ID, 'username' => 'root']);

        $this->actingAs($this->manager)->post('/admin/sites', validSite());

        expect($this->reporting->rolesFor('otheradmin'))->toContain('077 - Phoenix')
            ->and($this->reporting->rolesFor('sitemanager'))->toContain('077 - Phoenix')
            ->and($this->reporting->rolesFor('root'))->toBe([]);
    });

    it('adds the trailing slash the recording URLs need', function (): void {
        $this->actingAs($this->manager)->post('/admin/sites', validSite(['xcallyURL' => 'https://x.example.com', 'xcallyURL2' => '']));

        $site = Site::query()->where('siteNum', '077')->sole();
        expect($site->xcallyURL)->toBe('https://x.example.com/')
            ->and($site->xcallyURL2)->toBe('https://x.example.com/'); // .NET: "enter the same as XCally URL"
    });

    it('validates the form', function (array $input, string $field): void {
        Site::factory()->create(['siteNum' => '062']);

        $this->actingAs($this->manager)->post('/admin/sites', validSite($input))->assertSessionHasErrors($field);
    })->with([
        'missing number' => [['siteNum' => ''], 'siteNum'],
        'number not 3 digits' => [['siteNum' => '62'], 'siteNum'],
        'duplicate number' => [['siteNum' => '062'], 'siteNum'],
        'missing name' => [['siteName' => ''], 'siteName'],
        'missing OA password' => [['oaPass' => ''], 'oaPass'],
        'missing XCally password (.NET checked a misspelled field)' => [['xcallyPass' => ''], 'xcallyPass'],
        'bad URL' => [['xcallyURL' => 'not a url'], 'xcallyURL'],
        'missing SAVCC database' => [['savccReplicationDatabase' => ''], 'savccReplicationDatabase'],
    ]);
});

describe('editing', function (): void {
    beforeEach(function (): void {
        $cipher = app(LegacyCipher::class);
        $this->site = Site::factory()->create([
            'siteNum' => '062', 'siteName' => 'Atlanta',
            'oaPass' => $cipher->encrypt('Oa#Original'), 'xcallyPass' => $cipher->encrypt('Xc#Original'),
            'tz' => 'US/Eastern', 'triggerMins' => 30,
        ]);
    });

    it('keeps stored passwords when the fields are left blank (.NET wiped them)', function (): void {
        $this->actingAs($this->manager)
            ->put("/admin/sites/{$this->site->id}", validSite(['siteNum' => '062', 'siteName' => 'Atlanta North', 'oaPass' => '', 'xcallyPass' => '']))
            ->assertRedirect("/admin/sites/{$this->site->id}");

        $site = $this->site->fresh();
        $cipher = app(LegacyCipher::class);
        expect($site?->siteName)->toBe('Atlanta North')
            ->and($cipher->decrypt((string) $site?->oaPass))->toBe('Oa#Original')
            ->and($cipher->decrypt((string) $site?->xcallyPass))->toBe('Xc#Original')
            ->and($site?->tz)->toBe('US/Eastern'); // columns this form does not manage are untouched
    });

    it('replaces a password when a new one is given', function (): void {
        $this->actingAs($this->manager)->put("/admin/sites/{$this->site->id}", validSite(['siteNum' => '062', 'oaPass' => 'Oa#Rotated']));

        expect(app(LegacyCipher::class)->decrypt((string) $this->site->fresh()?->oaPass))->toBe('Oa#Rotated');
    });

    it('allows keeping its own site number', function (): void {
        $this->actingAs($this->manager)->put("/admin/sites/{$this->site->id}", validSite(['siteNum' => '062']))
            ->assertSessionHasNoErrors();
    });

    it('updates the reporting roles of the site\'s admins after a rename', function (): void {
        User::factory()->siteAdmin()->create(['username' => 'atladmin', 'site' => $this->site->id]);

        $this->actingAs($this->manager)->put("/admin/sites/{$this->site->id}", validSite(['siteNum' => '062', 'siteName' => 'Atlanta North']));

        expect($this->reporting->rolesFor('atladmin'))->toBe(['Answernet Default', '062 - Atlanta North']);
    });
});

describe('deleting', function (): void {
    beforeEach(function (): void {
        $this->first = Site::factory()->create(['siteNum' => '001']);
        $this->site = Site::factory()->create(['siteNum' => '062', 'siteName' => 'Atlanta']);
    });

    it('refuses while clients or site admins still belong to the site (.NET deleted them)', function (): void {
        User::factory()->siteAdmin()->create(['site' => $this->site->id]);
        $multi = User::factory()->create(['site' => $this->first->id]);
        $multi->forceFill(['multiSite' => true, 'siteList' => "{$this->first->id},{$this->site->id}", 'account' => 'A,B'])->save();

        $this->actingAs($this->manager)->delete("/admin/sites/{$this->site->id}", ['confirm' => '062'])
            ->assertSessionHasErrors('site');

        expect($this->site->fresh())->not->toBeNull()->and(User::query()->count())->toBe(3);
    });

    it('requires typing the site number to confirm', function (): void {
        $this->actingAs($this->manager)->delete("/admin/sites/{$this->site->id}", ['confirm' => 'yes'])
            ->assertSessionHasErrors('confirm');

        expect($this->site->fresh())->not->toBeNull();
    });

    it('deletes an unused site and moves System Admins to the first remaining site', function (): void {
        $admin = User::factory()->systemAdmin()->create(['site' => $this->site->id]);

        $this->actingAs($this->manager)->delete("/admin/sites/{$this->site->id}", ['confirm' => '062'])
            ->assertRedirect('/admin/sites')->assertSessionHas('status');

        expect($this->site->fresh())->toBeNull()
            ->and($admin->fresh()?->site)->toBe($this->first->id);
    });
});
