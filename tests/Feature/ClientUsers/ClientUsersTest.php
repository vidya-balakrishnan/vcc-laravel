<?php

declare(strict_types=1);

use App\Domain\Users\ClientPermission;
use App\Domain\Users\UserType;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function (): void {
    $this->atlanta = Site::factory()->create(['siteNum' => '062', 'siteName' => 'Atlanta']);
    $this->dallas = Site::factory()->create(['siteNum' => '044', 'siteName' => 'Dallas']);
    $this->siteAdmin = User::factory()->siteAdmin()->create(['site' => $this->atlanta->id]);
    $this->siteAccounts
        ->withAccount($this->atlanta, 'DDH3170', 'Downtown Dental')
        ->withAccount($this->atlanta, '075 - 6078', 'Riverside Vet')
        ->withAccount($this->dallas, 'TAG4810', 'Tag Plumbing')
        ->withCallType($this->atlanta, 'DDH3170', 12, 'Emergency')
        ->withCallType($this->dallas, 'TAG4810', 15, 'After hours');
});

/**
 * @param  array<string, mixed>  $overrides
 *
 * @return array<string, mixed>
 */
function clientUserForm(Site $site, array $overrides = []): array
{
    return [
        'fname' => 'Mary',
        'lname' => 'Jackson',
        'email' => 'mary@example.com',
        'username' => 'mjackson',
        'password' => 'Wind#Tunnel1',
        'password_confirmation' => 'Wind#Tunnel1',
        'pairs' => [['site' => (string) $site->id, 'account' => 'DDH3170'], ['site' => (string) $site->id, 'account' => ' 075 - 6078 ']],
        'permissions' => ['callLogs', 'recordings', 'onCall'],
        ...$overrides,
    ];
}

function singleSiteClient(Site $site, array $attributes = []): User
{
    $user = User::factory()->create(['site' => $site->id, 'username' => $attributes['username'] ?? fake()->unique()->userName(), 'password' => Hash::make('Original#1')]);
    $user->forceFill(['multiSite' => null, 'siteList' => null, 'account' => 'DDH3170', 'callLogs' => true, ...$attributes])->save();

    return $user;
}

describe('access (.NET ClientUsers redirected clients to /Main)', function (): void {
    it('is open to Site Admins and System Admins, not clients', function (): void {
        $this->actingAs($this->siteAdmin)->get('/client-users')->assertOk();
        $this->actingAs(User::factory()->systemAdmin()->create(['site' => $this->atlanta->id]))->get('/client-users')->assertOk();
        $this->actingAs(User::factory()->create(['site' => $this->atlanta->id]))->get('/client-users')->assertForbidden();
    });

    it('shows Client Users in the menu to admins', function (): void {
        $this->actingAs($this->siteAdmin)->get('/dashboard')->assertSee(route('client-users.index'))->assertDontSee(route('admin.multisite-clients.index'));
    });

    it('only opens clients of the admin\'s current site', function (string $method, string $suffix): void {
        $elsewhere = singleSiteClient($this->dallas);

        $this->actingAs($this->siteAdmin)->call($method, "/client-users/{$elsewhere->id}{$suffix}")->assertNotFound();
        expect($elsewhere->fresh())->not->toBeNull();
    })->with([['GET', ''], ['GET', '/edit'], ['PUT', ''], ['DELETE', '']]);

    it('never opens admins or multi-site clients (.NET Delete could remove a Site Admin)', function (): void {
        $otherAdmin = User::factory()->siteAdmin()->create(['site' => $this->atlanta->id]);
        $multi = User::factory()->create(['site' => $this->atlanta->id]);
        $multi->forceFill(['multiSite' => true, 'siteList' => (string) $this->atlanta->id])->save();

        $this->actingAs($this->siteAdmin)->delete("/client-users/{$otherAdmin->id}")->assertNotFound();
        $this->actingAs($this->siteAdmin)->get("/client-users/{$multi->id}")->assertNotFound();
        expect($otherAdmin->fresh())->not->toBeNull();
    });
});

describe('listing', function (): void {
    it('lists single-site clients of the current site with their accounts', function (): void {
        singleSiteClient($this->atlanta, ['lname' => 'Atlantaperson', 'account' => 'DDH3170,X1,X2,X3,X4,X5']);
        singleSiteClient($this->atlanta, ['lname' => 'Zeroflag', 'multiSite' => false]);
        singleSiteClient($this->dallas, ['lname' => 'Dallasperson']);
        $multi = User::factory()->create(['site' => $this->atlanta->id, 'lname' => 'Multiperson']);
        $multi->forceFill(['multiSite' => true])->save();

        $this->actingAs($this->siteAdmin)->get('/client-users')->assertOk()
            ->assertSeeInOrder(['Atlantaperson', 'DDH3170', '+2 more', 'Zeroflag'])
            ->assertDontSee('Dallasperson')->assertDontSee('Multiperson')->assertSee('062 - Atlanta');
    });

    it('searches by name, email or username', function (): void {
        singleSiteClient($this->atlanta, ['lname' => 'Findme']);
        singleSiteClient($this->atlanta, ['lname' => 'Hidden']);

        $this->actingAs($this->siteAdmin)->get('/client-users?q=findm')->assertSee('Findme')->assertDontSee('Hidden');
    });
});

describe('creating (.NET ClientUsers/Add)', function (): void {
    beforeEach(fn() => User::factory()->create(['username' => 'taken']));

    it('stores the client at the admin\'s site the way .NET did', function (): void {
        $this->actingAs($this->siteAdmin)->post('/client-users', clientUserForm($this->atlanta))
            ->assertRedirect()->assertSessionHasNoErrors();

        $user = User::query()->where('username', 'mjackson')->sole();

        expect($user->type)->toBe(UserType::Client)
            ->and($user->multiSite)->toBeFalse()
            ->and($user->site)->toBe($this->atlanta->id)
            ->and($user->siteList)->toBe((string) $this->atlanta->id)
            ->and($user->account)->toBe('DDH3170,075 - 6078')
            ->and($user->LDAP)->toBeFalse()
            ->and($user->hasClientPermission(ClientPermission::OnCall))->toBeTrue()
            ->and($user->reportList)->toBeNull()
            ->and(Hash::check('Wind#Tunnel1', (string) $user->password))->toBeTrue()
            ->and($this->reporting->provisionedPasswords['mjackson'])->toBe('Wind#Tunnel1');
    });

    it('stores report roles and dispatch call types', function (): void {
        $this->actingAs($this->siteAdmin)->post('/client-users', clientUserForm($this->atlanta, [
            'permissions' => ['callLogs', 'reports', 'dispatch'],
            'report_roles' => ['PUB - Service Level'],
            'call_types' => ['DDH3170:12'],
        ]))->assertSessionHasNoErrors();

        $user = User::query()->where('username', 'mjackson')->sole();
        expect($user->reportList)->toBe('PUB - Service Level')->and($user->callTypes)->toBe('DDH3170:12')
            ->and($this->reporting->rolesFor('mjackson'))->toBe(['PUB - Service Level']);
    });

    it('validates the form', function (array $input, string $field): void {
        $this->actingAs($this->siteAdmin)->post('/client-users', clientUserForm($this->atlanta, $input))->assertSessionHasErrors($field);

        expect(User::query()->where('username', 'mjackson')->exists())->toBeFalse();
    })->with([
        'no accounts' => [['pairs' => []], 'pairs'],
        'account at another site' => [['pairs' => [['site' => '999', 'account' => 'TAG4810']]], 'pairs.0.site'],
        'account with a comma' => [['pairs' => [['site' => '1', 'account' => 'A,B']]], 'pairs.0.account'],
        'call type of another account' => [['permissions' => ['callLogs', 'dispatch'], 'call_types' => ['TAG4810:15']], 'call_types.0'],
        'recordings without call logs' => [['permissions' => ['recordings']], 'permissions'],
        'taken username' => [['username' => 'TAKEN '], 'username'],
        'missing password' => [['password' => '', 'password_confirmation' => ''], 'password'],
    ]);

    it('checks the account site against the admin\'s own site', function (): void {
        $this->actingAs($this->siteAdmin)->post('/client-users', clientUserForm($this->dallas))->assertSessionHasErrors('pairs.0.site');
    });

    it('offers the site\'s accounts and call types to the form', function (): void {
        $this->actingAs($this->siteAdmin)->get('/client-users/create')->assertOk()->assertSee('062 - Atlanta');
        $this->actingAs($this->siteAdmin)->getJson("/admin/sites/{$this->atlanta->id}/accounts")->assertOk()->assertJsonCount(2, 'accounts');
        $this->actingAs($this->siteAdmin)->getJson("/admin/sites/{$this->dallas->id}/accounts")->assertForbidden();
        $this->actingAs($this->siteAdmin)->getJson('/client-users/call-types?' . http_build_query(['pairs' => [['site' => $this->dallas->id, 'account' => 'DDH3170']]]))
            ->assertOk()->assertJsonPath('callTypes.0.value', 'DDH3170:12');
    });
});

describe('editing and deleting (.NET ClientUsers/Edit, Delete)', function (): void {
    beforeEach(function (): void {
        $this->client = singleSiteClient($this->atlanta, ['username' => 'mjackson', 'account' => 'DDH3170, 075 - 6078', 'dispatch' => true, 'callTypes' => 'DDH3170:12']);
    });

    it('shows the accounts with names and the call types with titles', function (): void {
        $this->actingAs($this->siteAdmin)->get("/client-users/{$this->client->id}")->assertOk()
            ->assertSeeInOrder(['DDH3170', 'Downtown Dental', '075 - 6078', 'Riverside Vet'])->assertSee('Emergency');
    });

    it('pre-fills the edit form with every account', function (): void {
        $this->actingAs($this->siteAdmin)->get("/client-users/{$this->client->id}/edit")->assertOk()
            ->assertSee('value="DDH3170"', false)->assertSee('value="075 - 6078"', false)->assertSee('value="DDH3170:12"', false);
    });

    it('updates the client, keeping the username and password when left blank', function (): void {
        $this->actingAs($this->siteAdmin)->put("/client-users/{$this->client->id}", clientUserForm($this->atlanta, [
            'username' => 'ignored', 'password' => '', 'password_confirmation' => '', 'fname' => 'Marie',
            'pairs' => [['site' => (string) $this->atlanta->id, 'account' => '075 - 6078']],
        ]))->assertRedirect("/client-users/{$this->client->id}");

        $user = $this->client->fresh();
        expect($user?->username)->toBe('mjackson')->and($user?->fname)->toBe('Marie')
            ->and($user?->account)->toBe('075 - 6078')->and($user?->siteList)->toBe((string) $this->atlanta->id)
            ->and($user?->callTypes)->toBeNull()->and($user?->multiSite)->toBeFalse()
            ->and(Hash::check('Original#1', (string) $user?->password))->toBeTrue();
    });

    it('keeps network sign-in for the existing LDAP clients', function (): void {
        $this->client->forceFill(['LDAP' => true])->save();

        $this->actingAs($this->siteAdmin)->get("/client-users/{$this->client->id}/edit")->assertSee('Network (LDAP)');
        $this->actingAs($this->siteAdmin)->put("/client-users/{$this->client->id}", clientUserForm($this->atlanta, ['LDAP' => '1', 'password' => '', 'password_confirmation' => '']))
            ->assertSessionHasNoErrors();

        expect($this->client->fresh()?->LDAP)->toBeTrue();
    });

    it('deletes the client and its reporting user', function (): void {
        $this->actingAs($this->siteAdmin)->delete("/client-users/{$this->client->id}")->assertRedirect('/client-users');

        expect($this->client->fresh())->toBeNull()->and($this->reporting->callsFor('remove'))->toBe(['mjackson']);
    });
});
