<?php

declare(strict_types=1);

use App\Domain\Users\SystemPermission;
use App\Domain\Users\UserType;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

beforeEach(function (): void {
    $this->manager = User::factory()->systemAdmin()->withPermissions(SystemPermission::ManageSiteAdmins)->create();
    $this->atlanta = Site::factory()->create(['siteNum' => '062', 'siteName' => 'Atlanta']);
    $this->corporate = Site::factory()->create(['siteNum' => '099', 'siteName' => 'Corporate']);
});

function validSiteAdmin(Site $site, array $overrides = []): array
{
    return [
        'fname' => 'Grace',
        'lname' => 'Hopper',
        'email' => 'grace@example.com',
        'username' => 'ghopper',
        'LDAP' => '0',
        'password' => 'Cobol#1959',
        'password_confirmation' => 'Cobol#1959',
        'site' => (string) $site->id,
        ...$overrides,
    ];
}

describe('access', function (): void {
    it('requires the Site Admins permission', function (): void {
        $this->get('/admin/site-admins')->assertRedirect('/login');

        $this->actingAs(User::factory()->systemAdmin()->withPermissions(SystemPermission::ManageSystemAdmins)->create())
            ->get('/admin/site-admins')->assertForbidden();
        $this->actingAs(User::factory()->siteAdmin()->create(['siteAdmins' => true]))
            ->get('/admin/site-admins')->assertForbidden();

        $this->actingAs($this->manager)->get('/admin/site-admins')->assertOk();
    });

    it('only resolves site admin accounts', function (): void {
        $systemAdmin = User::factory()->systemAdmin()->create();
        $client = User::factory()->create();

        foreach ([$systemAdmin, $client] as $other) {
            $this->actingAs($this->manager)->get("/admin/site-admins/{$other->id}")->assertNotFound();
            $this->actingAs($this->manager)->delete("/admin/site-admins/{$other->id}")->assertNotFound();
        }
    });

    it('appears in the navigation only for permitted admins', function (): void {
        $this->actingAs($this->manager)->get('/dashboard')->assertSee(route('admin.site-admins.index'));
        $this->actingAs(User::factory()->systemAdmin()->create())->get('/dashboard')->assertDontSee(route('admin.site-admins.index'));
    });
});

describe('listing', function (): void {
    it('lists site admins with their site, by last name', function (): void {
        User::factory()->siteAdmin()->create(['lname' => 'Zimmer', 'site' => $this->corporate->id]);
        User::factory()->siteAdmin()->create(['lname' => 'Abbott', 'site' => $this->atlanta->id]);
        User::factory()->systemAdmin()->create(['lname' => 'Notsiteadmin']);

        $this->actingAs($this->manager)->get('/admin/site-admins')
            ->assertOk()
            ->assertSeeInOrder(['Abbott', '062 - Atlanta', 'Zimmer', '099 - Corporate'])
            ->assertDontSee('Notsiteadmin');
    });

    it('filters by site and searches', function (): void {
        User::factory()->siteAdmin()->create(['lname' => 'Atlantaperson', 'site' => $this->atlanta->id]);
        User::factory()->siteAdmin()->create(['lname' => 'Corporateperson', 'site' => $this->corporate->id]);

        $this->actingAs($this->manager)->get("/admin/site-admins?site={$this->atlanta->id}")
            ->assertSee('Atlantaperson')->assertDontSee('Corporateperson');
        $this->actingAs($this->manager)->get('/admin/site-admins?q=corporatep')
            ->assertSee('Corporateperson')->assertDontSee('Atlantaperson');
    });

    it('loads sites without N+1 queries (the .NET list lazy-loaded each site)', function (): void {
        User::factory()->siteAdmin()->count(30)->create(['site' => $this->atlanta->id]);
        $this->actingAs($this->manager);

        DB::enableQueryLog();
        $this->get('/admin/site-admins')->assertOk();

        expect(count(DB::getQueryLog()))->toBeLessThanOrEqual(5);
    });
});

describe('creating', function (): void {
    it('creates a site admin for one site and provisions reporting for that site', function (): void {
        $this->actingAs($this->manager)->post('/admin/site-admins', validSiteAdmin($this->atlanta))
            ->assertRedirect()->assertSessionHas('status');

        $user = User::query()->where('username', 'ghopper')->sole();

        expect($user->type)->toBe(UserType::SiteAdmin)
            ->and($user->site)->toBe($this->atlanta->id)
            ->and($user->siteList)->toBe((string) $this->atlanta->id)
            ->and($user->account)->toBe('0')
            ->and(Hash::check('Cobol#1959', (string) $user->password))->toBeTrue()
            ->and($this->reporting->rolesFor('ghopper'))->toBe(['Answernet Default', '062 - Atlanta']);
    });

    it('creates directory accounts without a password', function (): void {
        $this->actingAs($this->manager)
            ->post('/admin/site-admins', validSiteAdmin($this->atlanta, ['LDAP' => '1', 'password' => '', 'password_confirmation' => '']))
            ->assertSessionHasNoErrors();

        expect(User::query()->where('username', 'ghopper')->sole()->LDAP)->toBeTrue();
    });

    it('validates the form', function (array $input, string $field): void {
        $this->actingAs($this->manager)->post('/admin/site-admins', validSiteAdmin($this->atlanta, $input))
            ->assertSessionHasErrors($field);
    })->with([
        'no site' => [['site' => ''], 'site'],
        'unknown site' => [['site' => '9999'], 'site'],
        'bad email' => [['email' => 'nope'], 'email'],
        'short password' => [['password' => 'short', 'password_confirmation' => 'short'], 'password'],
        'missing last name' => [['lname' => ''], 'lname'],
    ]);

    it('rejects duplicate usernames', function (): void {
        User::factory()->create(['username' => 'GHopper']);

        $this->actingAs($this->manager)->post('/admin/site-admins', validSiteAdmin($this->atlanta))
            ->assertSessionHasErrors('username');
    });
});

describe('editing and deleting', function (): void {
    beforeEach(function (): void {
        $this->target = User::factory()->siteAdmin()->create([
            'username' => 'ghopper', 'site' => $this->atlanta->id, 'password' => Hash::make('Original#1'),
        ]);
        $this->target->forceFill(['siteList' => (string) $this->atlanta->id])->save();
    });

    it('shows the account', function (): void {
        $this->actingAs($this->manager)->get("/admin/site-admins/{$this->target->id}")
            ->assertOk()->assertSee('ghopper')->assertSee('062 - Atlanta');
    });

    it('moves a site admin to another site and updates reporting roles', function (): void {
        $this->actingAs($this->manager)
            ->put("/admin/site-admins/{$this->target->id}", validSiteAdmin($this->corporate, ['password' => '', 'password_confirmation' => '']))
            ->assertRedirect("/admin/site-admins/{$this->target->id}");

        $user = $this->target->fresh();
        expect($user?->site)->toBe($this->corporate->id)
            ->and($user?->siteList)->toBe((string) $this->corporate->id)
            ->and(Hash::check('Original#1', (string) $user?->password))->toBeTrue()
            ->and($this->reporting->rolesFor('ghopper'))->toBe(['Answernet Default', '099 - Corporate']);
    });

    it('keeps the username', function (): void {
        $this->actingAs($this->manager)->put("/admin/site-admins/{$this->target->id}", validSiteAdmin($this->atlanta, ['username' => 'renamed']));

        expect($this->target->fresh()?->username)->toBe('ghopper');
    });

    it('deletes the account and its reporting user', function (): void {
        $this->actingAs($this->manager)->delete("/admin/site-admins/{$this->target->id}")
            ->assertRedirect('/admin/site-admins');

        expect($this->target->fresh())->toBeNull()
            ->and($this->reporting->callsFor('remove'))->toBe(['ghopper']);
    });
});
