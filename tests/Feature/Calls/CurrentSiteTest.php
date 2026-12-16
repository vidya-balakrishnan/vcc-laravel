<?php

declare(strict_types=1);

use App\Models\Site;
use App\Models\User;

beforeEach(function (): void {
    $this->atlanta = Site::factory()->create(['siteNum' => '062', 'siteName' => 'Atlanta']);
    $this->dallas = Site::factory()->create(['siteNum' => '118', 'siteName' => 'Dallas']);
});

describe('which sites an account can work in (.NET Globals.canAccessSite)', function (): void {
    it('lets System Admins use any site', function (): void {
        $admin = User::factory()->systemAdmin()->create(['site' => $this->atlanta->id]);

        expect($admin->canAccessSite($this->dallas->id))->toBeTrue()
            ->and($admin->accessibleSites()->pluck('id')->all())->toBe([$this->atlanta->id, $this->dallas->id]);
    });

    it('limits multisite clients to their site list', function (): void {
        $client = User::factory()->create(['site' => $this->atlanta->id, 'multiSite' => true, 'siteList' => "{$this->dallas->id}", 'account' => 'ACME']);

        expect($client->canAccessSite($this->dallas->id))->toBeTrue()
            ->and($client->canAccessSite($this->atlanta->id))->toBeFalse();
    });

    it('keeps Site Admins and single-site clients on their own site', function (): void {
        $siteAdmin = User::factory()->siteAdmin()->create(['site' => $this->atlanta->id]);

        expect($siteAdmin->canAccessSite($this->atlanta->id))->toBeTrue()
            ->and($siteAdmin->canAccessSite($this->dallas->id))->toBeFalse()
            ->and($siteAdmin->accessibleSites()->count())->toBe(1);
    });
});

describe('client accounts at the current site (.NET Globals.currentSiteAccounts)', function (): void {
    it('uses every account of a single-site client', function (): void {
        $client = User::factory()->create(['site' => $this->atlanta->id, 'account' => '1001, 1002']);

        expect($client->currentSiteAccounts())->toBe(['1001', '1002']);
    });

    it('uses only the accounts paired with the current site for multisite clients', function (): void {
        $client = User::factory()->create([
            'site' => $this->dallas->id,
            'multiSite' => true,
            'siteList' => "{$this->atlanta->id},{$this->dallas->id},{$this->dallas->id}",
            'account' => 'A-1,D-1,D-2',
        ]);

        expect($client->currentSiteAccounts())->toBe(['D-1', 'D-2']);
    });
});

describe('switching site (.NET Admin/SetSite)', function (): void {
    it('saves the chosen site and returns to the page', function (): void {
        $admin = User::factory()->systemAdmin()->create(['site' => $this->atlanta->id]);

        $this->actingAs($admin)->from('/calls')
            ->put('/current-site', ['site' => $this->dallas->id])
            ->assertRedirect('/calls');

        expect($admin->fresh()->site)->toBe($this->dallas->id);
    });

    it('refuses sites the account cannot use', function (): void {
        $siteAdmin = User::factory()->siteAdmin()->create(['site' => $this->atlanta->id]);

        $this->actingAs($siteAdmin)->put('/current-site', ['site' => $this->dallas->id])->assertForbidden();

        expect($siteAdmin->fresh()->site)->toBe($this->atlanta->id);
    });

    it('shows the switcher only to accounts with more than one site', function (): void {
        $admin = User::factory()->systemAdmin()->create(['site' => $this->atlanta->id]);
        $siteAdmin = User::factory()->siteAdmin()->create(['site' => $this->atlanta->id]);

        $this->actingAs($admin)->get('/dashboard')->assertSee('data-site-switcher', false)->assertSee('062 - Atlanta');
        $this->actingAs($siteAdmin)->get('/dashboard')->assertDontSee('data-site-switcher', false)->assertSee('062 - Atlanta');
    });
});
