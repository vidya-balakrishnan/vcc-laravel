<?php

declare(strict_types=1);

use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

function portalUser(array $attributes = [], string $password = 'Secret#123'): User
{
    return User::factory()->systemAdmin()->create([
        'username' => 'jdoe',
        'password' => Hash::make($password),
        ...$attributes,
    ]);
}

it('shows the login page to guests', function (): void {
    $this->get('/login')
        ->assertOk()
        ->assertSee('name="username"', false)
        ->assertSee('name="password"', false)
        ->assertSee('Forgot password?');
});

it('sends the root URL to the login page for guests', function (): void {
    $this->get('/')->assertRedirect('/login');
});

it('redirects guests away from protected pages', function (): void {
    $this->get('/dashboard')->assertRedirect('/login');
});

it('signs a user in with their portal password', function (): void {
    $user = portalUser();

    $this->post('/login', ['username' => 'jdoe', 'password' => 'Secret#123'])
        ->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
});

it('matches usernames regardless of case or surrounding spaces', function (): void {
    $user = portalUser();

    $this->post('/login', ['username' => '  JDoe ', 'password' => 'Secret#123']);

    $this->assertAuthenticatedAs($user);
});

it('rejects a wrong password without revealing whether the username exists', function (): void {
    portalUser();

    $wrongPassword = $this->from('/login')->post('/login', ['username' => 'jdoe', 'password' => 'nope']);
    $unknownUser = $this->from('/login')->post('/login', ['username' => 'nobody', 'password' => 'nope']);

    $wrongPassword->assertRedirect('/login')->assertSessionHasErrors(['username' => __('auth.failed')]);
    $unknownUser->assertRedirect('/login')->assertSessionHasErrors(['username' => __('auth.failed')]);
    $this->assertGuest();
});

it('requires both a username and a password', function (): void {
    $this->post('/login', [])->assertSessionHasErrors(['username', 'password']);
    $this->assertGuest();
});

it('keeps the username but never the password after a failed attempt', function (): void {
    $this->from('/login')->post('/login', ['username' => 'jdoe', 'password' => 'nope'])
        ->assertSessionHasInput('username', 'jdoe')
        ->assertSessionMissing('_old_input.password');
});

it('throttles repeated failed attempts', function (): void {
    portalUser();

    foreach (range(1, 5) as $ignored) {
        $this->post('/login', ['username' => 'jdoe', 'password' => 'nope']);
    }

    $this->post('/login', ['username' => 'jdoe', 'password' => 'Secret#123'])
        ->assertSessionHasErrors('username');

    $this->assertGuest();
    expect(session('errors')->first('username'))->toContain('Too many login attempts');
});

it('clears the throttle after a successful login', function (): void {
    portalUser();
    $this->post('/login', ['username' => 'jdoe', 'password' => 'nope']);
    $this->post('/login', ['username' => 'jdoe', 'password' => 'Secret#123']);

    expect(RateLimiter::attempts('jdoe|127.0.0.1'))->toBe(0);
});

it('regenerates the session on login to prevent fixation', function (): void {
    portalUser();
    $this->get('/login');
    $before = session()->getId();

    $this->post('/login', ['username' => 'jdoe', 'password' => 'Secret#123']);

    expect(session()->getId())->not->toBe($before);
});

it('returns users to the page they originally requested', function (): void {
    portalUser();

    $this->get('/admin/system-users')->assertRedirect('/login');
    $this->post('/login', ['username' => 'jdoe', 'password' => 'Secret#123'])
        ->assertRedirect('/admin/system-users');
});

it('ignores off-site return URLs (open redirect in the .NET portal)', function (): void {
    portalUser();

    $this->post('/login?r=https://evil.example', ['username' => 'jdoe', 'password' => 'Secret#123', 'r' => 'https://evil.example'])
        ->assertRedirect('/dashboard');
});

it('sends signed-in users away from the login page', function (): void {
    $this->actingAs(portalUser())->get('/login')->assertRedirect('/dashboard');
});

describe('directory (LDAP) accounts', function (): void {
    it('authenticates against Active Directory, not the stored password', function (): void {
        $user = portalUser(['LDAP' => true], password: 'stale-cached');
        $this->directory->withAccount('jdoe', 'Ad#Password1');

        $this->post('/login', ['username' => 'jdoe', 'password' => 'Ad#Password1']);

        $this->assertAuthenticatedAs($user);
    });

    it('rejects the stored password when the directory says no', function (): void {
        portalUser(['LDAP' => true], password: 'stale-cached');
        $this->directory->withAccount('jdoe', 'Ad#Password1');

        $this->post('/login', ['username' => 'jdoe', 'password' => 'stale-cached']);

        $this->assertGuest();
    });

    it('syncs a changed directory password into the portal and reporting', function (): void {
        $user = portalUser(['LDAP' => true], password: 'old-password');
        $this->directory->withAccount('jdoe', 'New#Password2');

        $this->post('/login', ['username' => 'jdoe', 'password' => 'New#Password2']);

        expect(Hash::check('New#Password2', $user->fresh()?->password))->toBeTrue()
            ->and($this->reporting->callsFor('updatePassword'))->toBe(['jdoe']);
    });

    it('leaves the record untouched when the directory password has not changed', function (): void {
        portalUser(['LDAP' => true], password: 'Same#Password3');
        $this->directory->withAccount('jdoe', 'Same#Password3');

        $this->post('/login', ['username' => 'jdoe', 'password' => 'Same#Password3']);

        expect($this->reporting->calls)->toBe([]);
    });

    it('says network sign-in is unavailable instead of blaming the password', function (): void {
        portalUser(['LDAP' => true]);
        $this->directory->unavailable();

        $this->from('/login')->post('/login', ['username' => 'jdoe', 'password' => 'Ad#Password1'])
            ->assertSessionHasErrors(['username' => __('auth.directory_unavailable')]);

        $this->assertGuest();
    });

    it('still signs in portal-password users while the directory is down', function (): void {
        $user = portalUser();
        $this->directory->unavailable();

        $this->post('/login', ['username' => 'jdoe', 'password' => 'Secret#123']);

        $this->assertAuthenticatedAs($user);
    });

    it('explains that a directory-only account has no portal profile', function (): void {
        $this->directory->withAccount('adonly', 'Ad#Password1');

        $this->from('/login')->post('/login', ['username' => 'adonly', 'password' => 'Ad#Password1'])
            ->assertSessionHasErrors(['username' => __('auth.directory_only')]);

        $this->assertGuest();
    });
});

describe('legacy post-login rules', function (): void {
    it('assigns the first site (by site number) to a System Admin without one', function (): void {
        Site::factory()->create(['siteNum' => '099']);
        $first = Site::factory()->create(['siteNum' => '010']);
        $user = portalUser(['site' => null]);

        $this->post('/login', ['username' => 'jdoe', 'password' => 'Secret#123']);

        expect($user->fresh()?->site)->toBe($first->id);
    });

    it('moves a multi-site user onto one of their sites', function (): void {
        $a = Site::factory()->create();
        $b = Site::factory()->create();
        $other = Site::factory()->create();
        $user = portalUser(['type' => 1, 'site' => $other->id]);
        $user->forceFill(['multiSite' => true, 'siteList' => "{$a->id},{$b->id}"])->save();

        $this->post('/login', ['username' => 'jdoe', 'password' => 'Secret#123']);

        expect($user->fresh()?->site)->toBe($a->id);
    });
});

describe('logout', function (): void {
    it('signs the user out and invalidates the session', function (): void {
        $this->actingAs(portalUser())
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    });

    it('cannot be triggered by a GET request (CSRF-safe)', function (): void {
        $this->actingAs(portalUser())->get('/logout')->assertMethodNotAllowed();
        $this->assertAuthenticated();
    });
});
