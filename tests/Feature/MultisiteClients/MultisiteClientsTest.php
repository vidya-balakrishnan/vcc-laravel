<?php

declare(strict_types=1);

use App\Domain\Users\ClientPermission;
use App\Domain\Users\UserType;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function (): void {
    $this->admin = User::factory()->systemAdmin()->create(); // any System Admin, as in .NET
    $this->atlanta = Site::factory()->create(['siteNum' => '062', 'siteName' => 'Atlanta']);
    $this->dallas = Site::factory()->create(['siteNum' => '044', 'siteName' => 'Dallas']);
    $this->siteAccounts
        ->withAccount($this->atlanta, 'DDH3170', 'Downtown Dental')
        ->withAccount($this->dallas, 'TAG4810', 'Tag Plumbing')
        ->withCallType($this->atlanta, 'DDH3170', 12, 'Emergency')
        ->withCallType($this->dallas, 'TAG4810', 15, 'After hours');
});

function multisiteClient(Site $first, Site $second, array $overrides = []): array
{
    return [
        'fname' => 'Mary',
        'lname' => 'Jackson',
        'email' => 'mary@example.com',
        'username' => 'mjackson',
        'password' => 'Wind#Tunnel1',
        'password_confirmation' => 'Wind#Tunnel1',
        'pairs' => [
            ['site' => (string) $first->id, 'account' => 'DDH3170'],
            ['site' => (string) $second->id, 'account' => 'TAG4810'],
        ],
        'permissions' => ['callLogs', 'recordings', 'onCall'],
        ...$overrides,
    ];
}

describe('access', function (): void {
    it('is open to every System Admin, like the .NET screen', function (): void {
        $this->actingAs($this->admin)->get('/admin/multisite-clients')->assertOk();
        $this->actingAs(User::factory()->siteAdmin()->create())->get('/admin/multisite-clients')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/admin/multisite-clients')->assertForbidden();
    });

    it('only resolves multi-site client accounts', function (): void {
        $singleSiteClient = User::factory()->create();

        $this->actingAs($this->admin)->get("/admin/multisite-clients/{$singleSiteClient->id}")->assertNotFound();
        $this->actingAs($this->admin)->get("/admin/multisite-clients/{$this->admin->id}/edit")->assertNotFound();
    });
});

describe('listing', function (): void {
    it('lists multi-site clients with their sites', function (): void {
        $client = User::factory()->create(['lname' => 'Clientperson']);
        $client->forceFill(['multiSite' => true, 'siteList' => "{$this->atlanta->id},{$this->dallas->id}", 'account' => 'DDH3170,TAG4810'])->save();
        User::factory()->create(['lname' => 'Singlesiteperson']);

        $this->actingAs($this->admin)->get('/admin/multisite-clients')
            ->assertOk()
            ->assertSee('Clientperson')
            ->assertSee('062 - Atlanta')
            ->assertSee('044 - Dallas')
            ->assertDontSee('Singlesiteperson');
    });
});

describe('creating', function (): void {
    it('stores site/account pairs in the legacy columns', function (): void {
        $this->actingAs($this->admin)->post('/admin/multisite-clients', multisiteClient($this->dallas, $this->atlanta))
            ->assertRedirect()->assertSessionHasNoErrors();

        $user = User::query()->where('username', 'mjackson')->sole();

        expect($user->type)->toBe(UserType::Client)
            ->and($user->multiSite)->toBeTrue()
            ->and($user->site)->toBe($this->dallas->id)
            ->and($user->siteList)->toBe("{$this->dallas->id},{$this->atlanta->id}")
            ->and($user->account)->toBe('DDH3170,TAG4810')
            ->and($user->hasClientPermission(ClientPermission::CallLogs))->toBeTrue()
            ->and($user->hasClientPermission(ClientPermission::Dispatch))->toBeFalse()
            ->and($user->reportList)->toBeNull()
            ->and($user->callTypes)->toBeNull()
            ->and(Hash::check('Wind#Tunnel1', (string) $user->password))->toBeTrue();
    });

    it('stores report roles and dispatch call types when those permissions are granted', function (): void {
        $this->actingAs($this->admin)->post('/admin/multisite-clients', multisiteClient($this->atlanta, $this->dallas, [
            'permissions' => ['callLogs', 'reports', 'dispatch'],
            'report_roles' => ['PUB - Service Level', 'PUB - Export Messages'],
            'call_types' => ['DDH3170:12', 'TAG4810:15'],
        ]))->assertSessionHasNoErrors();

        $user = User::query()->where('username', 'mjackson')->sole();

        expect($user->reportList)->toBe('PUB - Service Level|PUB - Export Messages')
            ->and($user->callTypes)->toBe('DDH3170:12|TAG4810:15')
            ->and($this->reporting->rolesFor('mjackson'))->toBe(['PUB - Service Level', 'PUB - Export Messages'])
            ->and($this->reporting->provisionedPasswords['mjackson'])->toBe('Wind#Tunnel1');
    });

    it('drops report roles and call types for permissions that are not granted', function (): void {
        $this->actingAs($this->admin)->post('/admin/multisite-clients', multisiteClient($this->atlanta, $this->dallas, [
            'report_roles' => ['PUB - Service Level'],
            'call_types' => ['DDH3170:12'],
        ]));

        $user = User::query()->where('username', 'mjackson')->sole();
        expect($user->reportList)->toBeNull()->and($user->callTypes)->toBeNull();
    });

    it('validates the form', function (array $input, string $field): void {
        $this->actingAs($this->admin)
            ->post('/admin/multisite-clients', multisiteClient($this->atlanta, $this->dallas, $input))
            ->assertSessionHasErrors($field);

        expect(User::query()->where('username', 'mjackson')->exists())->toBeFalse();
    })->with([
        'no site accounts' => [['pairs' => []], 'pairs'],
        'unknown site' => [['pairs' => [['site' => '9999', 'account' => 'X1']]], 'pairs.0.site'],
        'account with a comma' => [['pairs' => [['site' => '1', 'account' => 'A,B']]], 'pairs.0.account'],
        'dispatch without call types' => [['permissions' => ['callLogs', 'dispatch'], 'call_types' => []], 'call_types'],
        'call type for another account' => [['permissions' => ['callLogs', 'dispatch'], 'call_types' => ['OTHER:5']], 'call_types.0'],
        'recordings without call logs' => [['permissions' => ['recordings']], 'permissions'],
        'unknown permission' => [['permissions' => ['systemAdmins']], 'permissions.0'],
        'report role with a pipe' => [['permissions' => ['reports'], 'report_roles' => ['A|B']], 'report_roles.0'],
        'missing password' => [['password' => '', 'password_confirmation' => ''], 'password'],
    ]);
});

describe('editing and deleting', function (): void {
    beforeEach(function (): void {
        $this->client = User::factory()->create(['username' => 'mjackson', 'password' => Hash::make('Original#1')]);
        $this->client->forceFill([
            'multiSite' => true, 'site' => $this->atlanta->id, 'siteList' => (string) $this->atlanta->id,
            'account' => 'DDH3170', 'callLogs' => true, 'dispatch' => true, 'callTypes' => 'DDH3170:12',
        ])->save();
    });

    it('shows the pairs with account names and call types with titles', function (): void {
        $this->actingAs($this->admin)->get("/admin/multisite-clients/{$this->client->id}")
            ->assertOk()
            ->assertSee('062 - Atlanta')
            ->assertSee('DDH3170')
            ->assertSee('Downtown Dental')
            ->assertSee('Emergency');
    });

    it('still shows the account when the replication server is unavailable', function (): void {
        $this->siteAccounts->unavailable();

        $this->actingAs($this->admin)->get("/admin/multisite-clients/{$this->client->id}")
            ->assertOk()
            ->assertSee('DDH3170')
            ->assertSee('Account names are unavailable');
    });

    it('pre-fills the edit form from the legacy columns', function (): void {
        $this->actingAs($this->admin)->get("/admin/multisite-clients/{$this->client->id}/edit")
            ->assertOk()
            ->assertSee('value="DDH3170"', false)
            ->assertSee('value="DDH3170:12"', false);
    });

    it('updates pairs and permissions, keeping the password when left blank', function (): void {
        $this->actingAs($this->admin)->put("/admin/multisite-clients/{$this->client->id}", multisiteClient($this->dallas, $this->atlanta, [
            'username' => 'ignored', 'password' => '', 'password_confirmation' => '',
        ]))->assertRedirect("/admin/multisite-clients/{$this->client->id}");

        $user = $this->client->fresh();
        expect($user?->username)->toBe('mjackson')
            ->and($user?->siteList)->toBe("{$this->dallas->id},{$this->atlanta->id}")
            ->and($user?->site)->toBe($this->dallas->id)
            ->and($user?->callTypes)->toBeNull()
            ->and(Hash::check('Original#1', (string) $user?->password))->toBeTrue()
            ->and($this->reporting->provisionedPasswords['mjackson'])->toBeNull();
    });

    it('deletes the account and its reporting user', function (): void {
        $this->actingAs($this->admin)->delete("/admin/multisite-clients/{$this->client->id}")
            ->assertRedirect('/admin/multisite-clients');

        expect($this->client->fresh())->toBeNull()
            ->and($this->reporting->callsFor('remove'))->toBe(['mjackson']);
    });
});

describe('lookups for the form', function (): void {
    it('lists a site\'s client accounts', function (): void {
        $this->actingAs($this->admin)->getJson("/admin/sites/{$this->atlanta->id}/accounts")
            ->assertOk()
            ->assertExactJson(['accounts' => [['number' => 'DDH3170', 'name' => 'Downtown Dental', 'label' => 'DDH3170 - Downtown Dental']]]);
    });

    it('lists the call types of the chosen site accounts', function (): void {
        $this->actingAs($this->admin)->getJson('/admin/multisite-clients/call-types?' . http_build_query(['pairs' => [
            ['site' => $this->atlanta->id, 'account' => 'DDH3170'],
            ['site' => $this->dallas->id, 'account' => 'TAG4810'],
        ]]))
            ->assertOk()
            ->assertJsonPath('callTypes.0', ['value' => 'DDH3170:12', 'label' => '062 - Atlanta · DDH3170 · Emergency'])
            ->assertJsonPath('callTypes.1.value', 'TAG4810:15');
    });

    it('reports when the account source is unavailable', function (): void {
        $this->siteAccounts->unavailable();

        $this->actingAs($this->admin)->getJson("/admin/sites/{$this->atlanta->id}/accounts")
            ->assertServiceUnavailable()
            ->assertJsonStructure(['message']);
    });

    it('is only for System Admins', function (): void {
        $this->actingAs(User::factory()->siteAdmin()->create())->getJson("/admin/sites/{$this->atlanta->id}/accounts")->assertForbidden();
    });
});
