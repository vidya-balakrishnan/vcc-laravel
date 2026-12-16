<?php

declare(strict_types=1);

use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function (): void {
    $this->site = Site::factory()->create(['siteNum' => '062', 'siteName' => 'Atlanta']);
    $this->user = User::factory()->create(['site' => $this->site->id, 'username' => 'mjackson', 'password' => Hash::make('Original#1')]);
});

/**
 * @return array<string, string>
 */
function passwordForm(array $overrides = []): array
{
    return ['current_password' => 'Original#1', 'password' => 'Brand#New22', 'password_confirmation' => 'Brand#New22', ...$overrides];
}

describe('change password (.NET ChangePass)', function (): void {
    it('needs to be signed in', function (): void {
        $this->get('/password')->assertRedirect('/login');
        $this->put('/password', passwordForm())->assertRedirect('/login');
    });

    it('shows the form, linked from the menu and the dashboard', function (): void {
        $this->actingAs($this->user)->get('/password')->assertOk()->assertSee('Current password')->assertDontSee('data-site-switcher', false);
        $this->actingAs($this->user)->get('/dashboard')->assertSee(route('password.edit'));
    });

    it('changes the password and the reporting password', function (): void {
        $this->actingAs($this->user)->put('/password', passwordForm())->assertRedirect('/password')->assertSessionHas('status');

        expect(Hash::check('Brand#New22', (string) $this->user->fresh()?->password))->toBeTrue()
            ->and($this->reporting->callsFor('updatePassword'))->toBe(['mjackson']);
    });

    it('asks for the current password (.NET did not)', function (): void {
        $this->actingAs($this->user)->put('/password', passwordForm(['current_password' => 'Wrong#123']))->assertSessionHasErrors('current_password');

        expect(Hash::check('Original#1', (string) $this->user->fresh()?->password))->toBeTrue()
            ->and($this->reporting->callsFor('updatePassword'))->toBe([]);
    });

    it('validates the new password', function (array $change, string $field): void {
        $this->actingAs($this->user)->put('/password', passwordForm($change))->assertSessionHasErrors($field);
        expect(Hash::check('Original#1', (string) $this->user->fresh()?->password))->toBeTrue();
    })->with([
        'too short' => [['password' => 'Ab#1', 'password_confirmation' => 'Ab#1'], 'password'],
        'not confirmed' => [['password_confirmation' => 'Other#123'], 'password'],
        'same as current' => [['password' => 'Original#1', 'password_confirmation' => 'Original#1'], 'password'],
        'missing' => [['password' => '', 'password_confirmation' => ''], 'password'],
    ]);

    it('sends network (LDAP) accounts to their network password instead', function (): void {
        $this->user->forceFill(['LDAP' => true])->save();

        $this->actingAs($this->user)->get('/password')->assertOk()->assertSee('network password')->assertDontSee('Current password');
        $this->actingAs($this->user)->put('/password', passwordForm())->assertForbidden();
        $this->actingAs($this->user)->get('/dashboard')->assertDontSee(route('password.edit'));
    });

    it('limits attempts at the current password', function (): void {
        foreach (range(1, 6) as $attempt) {
            $this->actingAs($this->user)->put('/password', passwordForm(['current_password' => "Wrong#{$attempt}"]));
        }

        $this->actingAs($this->user)->put('/password', passwordForm())->assertStatus(429);
    });
});

describe('site information on the dashboard', function (): void {
    it('shows the current site', function (): void {
        $this->actingAs($this->user)->get('/dashboard')->assertOk()
            ->assertSee('id="dashboard-site"', false)->assertSee('062 - Atlanta')->assertSee('US/Eastern');
    });

    it('tells multi-site accounts how many sites they can switch between', function (): void {
        Site::factory()->create(['siteNum' => '044', 'siteName' => 'Dallas']);
        $admin = User::factory()->systemAdmin()->create(['site' => $this->site->id]);

        $this->actingAs($admin)->get('/dashboard')->assertSee('062 - Atlanta')->assertSee('2 sites')->assertDontSee('data-site-switcher', false);
    });

    it('lists a client\'s accounts at the site', function (): void {
        $this->user->forceFill(['account' => 'DDH3170,075 - 6078'])->save();

        $this->actingAs($this->user)->get('/dashboard')->assertSee('DDH3170')->assertSee('075 - 6078');
    });
});
