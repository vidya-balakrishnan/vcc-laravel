<?php

declare(strict_types=1);

use App\Domain\Users\SystemPermission;
use App\Domain\Users\UserType;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function (): void {
    $this->manager = User::factory()->systemUserManager()->create();
    Site::factory()->create(['siteNum' => '099', 'siteName' => 'Corporate']);
    Site::factory()->create(['siteNum' => '062', 'siteName' => 'Atlanta']);
});

function validSystemUser(array $overrides = []): array
{
    return [
        'fname' => 'Ada',
        'lname' => 'Lovelace',
        'email' => 'ada@example.com',
        'username' => 'alovelace',
        'LDAP' => '0',
        'password' => 'Engine#1843',
        'password_confirmation' => 'Engine#1843',
        'permissions' => ['siteAdmins', 'manuals'],
        ...$overrides,
    ];
}

describe('viewing', function (): void {
    it('shows an account with its permissions and home site', function (): void {
        $site = Site::query()->where('siteNum', '062')->firstOrFail();
        $user = User::factory()->systemAdmin()->withPermissions(SystemPermission::EditSites)->create([
            'fname' => 'Ada', 'lname' => 'Lovelace', 'username' => 'alovelace', 'site' => $site->id,
        ]);

        $this->actingAs($this->manager)->get("/admin/system-users/{$user->id}")
            ->assertOk()
            ->assertSee('Ada Lovelace')
            ->assertSee('alovelace')
            ->assertSee('062 - Atlanta')
            ->assertSee(SystemPermission::EditSites->label())
            ->assertDontSee($user->password);
    });
});

describe('creating', function (): void {
    it('creates a System Admin with a password the .NET portal can verify', function (): void {
        $this->actingAs($this->manager)
            ->post('/admin/system-users', validSystemUser())
            ->assertRedirect()
            ->assertSessionHas('status');

        $user = User::query()->where('username', 'alovelace')->sole();

        expect($user->type)->toBe(UserType::SystemAdmin)
            ->and($user->account)->toBe('0')
            ->and($user->LDAP)->toBeFalse()
            ->and(Hash::check('Engine#1843', $user->password))->toBeTrue()
            ->and($user->hasPermission(SystemPermission::ManageSiteAdmins))->toBeTrue()
            ->and($user->hasPermission(SystemPermission::ManageManuals))->toBeTrue()
            ->and($user->hasPermission(SystemPermission::EditSites))->toBeFalse()
            ->and($user->hasPermission(SystemPermission::ManageSystemAdmins))->toBeFalse();
    });

    it('provisions the reporting account with the default role plus every site', function (): void {
        $this->actingAs($this->manager)->post('/admin/system-users', validSystemUser());

        expect($this->reporting->rolesFor('alovelace'))->toBe(['Answernet Default', '062 - Atlanta', '099 - Corporate'])
            ->and($this->reporting->provisionedPasswords['alovelace'])->toBe('Engine#1843');
    });

    it('creates directory accounts without a password and never with a guessable one', function (): void {
        $this->actingAs($this->manager)
            ->post('/admin/system-users', validSystemUser(['LDAP' => '1', 'password' => '', 'password_confirmation' => '']))
            ->assertSessionHasNoErrors();

        $user = User::query()->where('username', 'alovelace')->sole();

        expect($user->LDAP)->toBeTrue()
            ->and(Hash::check('answernet', (string) $user->password))->toBeFalse() // the .NET default
            ->and($user->password)->not->toBeEmpty();
    });

    it('validates the form', function (array $input, string $field): void {
        $this->actingAs($this->manager)
            ->post('/admin/system-users', validSystemUser($input))
            ->assertSessionHasErrors($field);

        expect(User::query()->where('username', 'alovelace')->exists())->toBeFalse();
    })->with([
        'missing first name' => [['fname' => ''], 'fname'],
        'missing last name' => [['lname' => ''], 'lname'],
        'invalid email' => [['email' => 'not-an-email'], 'email'],
        'missing username' => [['username' => ''], 'username'],
        'username with spaces' => [['username' => 'a lovelace'], 'username'],
        'missing password' => [['password' => '', 'password_confirmation' => ''], 'password'],
        'short password' => [['password' => 'short', 'password_confirmation' => 'short'], 'password'],
        'unconfirmed password' => [['password_confirmation' => 'Different#1'], 'password'],
        'unknown permission' => [['permissions' => ['type']], 'permissions.0'],
    ]);

    it('rejects a username that already exists, ignoring case and spaces', function (): void {
        User::factory()->create(['username' => ' ALovelace ']);

        $this->actingAs($this->manager)
            ->post('/admin/system-users', validSystemUser())
            ->assertSessionHasErrors(['username' => 'This username is already taken.']);
    });

    it('ignores attempts to set protected columns', function (): void {
        $this->actingAs($this->manager)->post('/admin/system-users', validSystemUser(['type' => 1, 'account' => '999', 'id' => 500]));

        $user = User::query()->where('username', 'alovelace')->sole();
        expect($user->type)->toBe(UserType::SystemAdmin)->and($user->account)->toBe('0')->and($user->id)->not->toBe(500);
    });
});

describe('editing', function (): void {
    beforeEach(function (): void {
        $this->target = User::factory()->systemAdmin()->create([
            'username' => 'alovelace', 'password' => Hash::make('Original#1'), 'fname' => 'Ada', 'lname' => 'Lovelace',
        ]);
    });

    it('shows the form with the username locked', function (): void {
        $this->actingAs($this->manager)->get("/admin/system-users/{$this->target->id}/edit")
            ->assertOk()
            ->assertSee('value="alovelace"', false)
            ->assertSee('readonly', false);
    });

    it('updates details and permissions but keeps the password when left blank', function (): void {
        $this->actingAs($this->manager)
            ->put("/admin/system-users/{$this->target->id}", validSystemUser([
                'fname' => 'Augusta', 'password' => '', 'password_confirmation' => '', 'permissions' => ['sites'],
            ]))
            ->assertRedirect("/admin/system-users/{$this->target->id}");

        $user = $this->target->fresh();
        expect($user?->fname)->toBe('Augusta')
            ->and($user?->hasPermission(SystemPermission::EditSites))->toBeTrue()
            ->and($user?->hasPermission(SystemPermission::ManageSiteAdmins))->toBeFalse()
            ->and(Hash::check('Original#1', (string) $user?->password))->toBeTrue()
            ->and($this->reporting->provisionedPasswords['alovelace'])->toBeNull();
    });

    it('changes the password when a new one is given', function (): void {
        $this->actingAs($this->manager)->put("/admin/system-users/{$this->target->id}", validSystemUser([
            'password' => 'Brand#New2', 'password_confirmation' => 'Brand#New2',
        ]));

        expect(Hash::check('Brand#New2', (string) $this->target->fresh()?->password))->toBeTrue()
            ->and($this->reporting->provisionedPasswords['alovelace'])->toBe('Brand#New2');
    });

    it('never changes the username', function (): void {
        $this->actingAs($this->manager)->put("/admin/system-users/{$this->target->id}", validSystemUser(['username' => 'hijacked']));

        expect($this->target->fresh()?->username)->toBe('alovelace');
    });

    it('stops managers from removing their own System Admins permission', function (): void {
        $this->actingAs($this->manager)
            ->put("/admin/system-users/{$this->manager->id}", validSystemUser(['permissions' => ['manuals'], 'password' => '', 'password_confirmation' => '']))
            ->assertSessionHasErrors('permissions');

        expect($this->manager->fresh()?->hasPermission(SystemPermission::ManageSystemAdmins))->toBeTrue();
    });

    it('lets managers edit their own details', function (): void {
        $this->actingAs($this->manager)
            ->put("/admin/system-users/{$this->manager->id}", validSystemUser(['fname' => 'Self', 'permissions' => ['systemAdmins'], 'password' => '', 'password_confirmation' => '']))
            ->assertSessionHasNoErrors();

        expect($this->manager->fresh()?->fname)->toBe('Self');
    });
});

describe('deleting', function (): void {
    it('deletes the account and its reporting user', function (): void {
        $target = User::factory()->systemAdmin()->create(['username' => 'leaving']);

        $this->actingAs($this->manager)->delete("/admin/system-users/{$target->id}")
            ->assertRedirect('/admin/system-users')
            ->assertSessionHas('status');

        expect(User::query()->whereKey($target->id)->exists())->toBeFalse()
            ->and($this->reporting->callsFor('remove'))->toBe(['leaving']);
    });

    it('cannot delete your own account', function (): void {
        $this->actingAs($this->manager)->delete("/admin/system-users/{$this->manager->id}")->assertForbidden();

        expect($this->manager->fresh())->not->toBeNull();
    });

    it('cannot be triggered by a GET link (CSRF in the .NET portal)', function (): void {
        $target = User::factory()->systemAdmin()->create();

        $this->actingAs($this->manager)->get("/admin/system-users/{$target->id}/delete")->assertNotFound();
        expect($target->fresh())->not->toBeNull();
    });
});

describe('form defaults', function (): void {
    it('pre-selects portal sign-in for new accounts', function (): void {
        $this->actingAs($this->manager)->get('/admin/system-users/create')
            ->assertSee('name="LDAP" value="0" class="mt-0.5 size-4 accent-brand-600" checked', false);
    });

    it('pre-selects network sign-in when editing a directory account', function (): void {
        $user = User::factory()->systemAdmin()->ldap()->create();

        $this->actingAs($this->manager)->get("/admin/system-users/{$user->id}/edit")
            ->assertSee('name="LDAP" value="1" class="mt-0.5 size-4 accent-brand-600" checked', false);
    });

    it('keeps the chosen sign-in method after a validation error', function (): void {
        $this->actingAs($this->manager)
            ->from('/admin/system-users/create')
            ->followingRedirects()
            ->post('/admin/system-users', validSystemUser(['LDAP' => '1', 'email' => 'bad', 'password' => '', 'password_confirmation' => '']))
            ->assertSee('name="LDAP" value="1" class="mt-0.5 size-4 accent-brand-600" checked', false);
    });
});
