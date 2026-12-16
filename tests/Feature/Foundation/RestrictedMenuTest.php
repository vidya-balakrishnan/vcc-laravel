<?php

declare(strict_types=1);

use App\Models\Site;
use App\Models\User;

beforeEach(function (): void {
    config(['vcc.restricted_menu_usernames' => ['jetspring']]);
    $this->site = Site::factory()->create();
    $this->jetspring = User::factory()->siteAdmin()->create(['site' => $this->site->id, 'username' => 'JetSpring ']);
    $this->otherAdmin = User::factory()->siteAdmin()->create(['site' => $this->site->id, 'username' => 'dana']);
});

describe('restricted menu usernames (.NET hard-coded "jetspring")', function (): void {
    it('reads the usernames from VCC_RESTRICTED_MENU_USERNAMES, case- and space-insensitive', function (): void {
        expect($this->jetspring->hasRestrictedMenu())->toBeTrue()
            ->and($this->otherAdmin->hasRestrictedMenu())->toBeFalse();

        config(['vcc.restricted_menu_usernames' => []]);
        expect($this->jetspring->hasRestrictedMenu())->toBeFalse();
    });

    it('leaves Reports, Client Users and Tools out of the menu and the dashboard', function (): void {
        $this->actingAs($this->jetspring)->get('/dashboard')->assertOk()
            ->assertDontSee(route('reports.index'))->assertDontSee(route('client-users.index'))->assertDontSee(route('tools.index'))
            ->assertSee(route('calls.index'));

        $this->actingAs($this->otherAdmin)->get('/dashboard')
            ->assertSee(route('reports.index'))->assertSee(route('client-users.index'))->assertSee(route('tools.index'));
    });

    it('blocks those pages too (.NET only hid the links)', function (string $method, string $url): void {
        $this->actingAs($this->jetspring)->call($method, $url)->assertForbidden();
    })->with([
        ['GET', '/reports'], ['POST', '/reports'], ['GET', '/client-users'], ['GET', '/client-users/create'],
        ['GET', '/tools'], ['GET', '/tools/manuals'], ['GET', '/tools/videos'], ['GET', '/tools/vcq-monitors'],
    ]);

    it('keeps Reports for a restricted client who has the Reports permission, as .NET did', function (): void {
        $client = User::factory()->create(['site' => $this->site->id, 'username' => 'jetspring', 'reports' => true]);

        expect($client->canUseReports())->toBeTrue()->and($client->canUseTools())->toBeFalse();
    });

    it('can be switched off', function (): void {
        config(['vcc.restricted_menu_usernames' => []]);

        $this->actingAs($this->jetspring)->get('/tools')->assertOk();
    });
});
