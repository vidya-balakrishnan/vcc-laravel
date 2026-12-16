<?php

declare(strict_types=1);

use App\Domain\Users\SystemPermission;
use App\Models\Site;
use App\Models\User;

beforeEach(function (): void {
    $this->atlanta = Site::factory()->create(['siteNum' => '062', 'siteName' => 'Atlanta']);
    $this->dallas = Site::factory()->create(['siteNum' => '044', 'siteName' => 'Dallas']);
    $this->admin = User::factory()->systemAdmin()
        ->withPermissions(SystemPermission::ManageSystemAdmins, SystemPermission::ManageSiteAdmins, SystemPermission::EditSites, SystemPermission::ManageManuals)
        ->create(['site' => $this->atlanta->id]);
});

describe('site selector in the top header', function (): void {
    it('is in the header of site pages, not in the sidebar', function (): void {
        $html = $this->actingAs($this->admin)->get('/tools')->assertOk()->getContent();

        $header = str($html)->between('<header', '</header>')->value();
        $sidebar = str($html)->between('<aside', '</aside>')->value();

        expect($header)->toContain('data-site-switcher')->toContain('044 - Dallas')
            ->and($sidebar)->not->toContain('data-site-switcher')->not->toContain('current-site');
    });

    it('is not shown on the Administration pages', function (string $url): void {
        $this->actingAs($this->admin)->get($url)->assertOk()->assertDontSee('data-site-switcher', false)->assertDontSee('data-site-current', false);
    })->with(['/admin/system-users', '/admin/site-admins', '/admin/sites', '/admin/manuals', '/admin/manual-categories', '/admin/multisite-clients']);

    it('is shown on the dashboard', function (): void {
        $html = $this->actingAs($this->admin)->get('/dashboard')->assertOk()->getContent();

        expect(str($html)->between('<header', '</header>')->value())->toContain('data-site-switcher')->toContain('062 - Atlanta');
    });

    it('shows the site without a selector to accounts with one site', function (): void {
        $siteAdmin = User::factory()->siteAdmin()->create(['site' => $this->atlanta->id]);

        $this->actingAs($siteAdmin)->get('/tools')->assertSee('data-site-current', false)->assertSee('062 - Atlanta')->assertDontSee('data-site-switcher', false);
    });
});

describe('dashboard', function (): void {
    it('has an Administration section in the same order as the sidebar', function (): void {
        $html = $this->actingAs($this->admin)->get('/dashboard')->assertOk()->getContent();
        $section = str($html)->after('id="dashboard-administration"')->value();

        expect($section)->toContain('Administration');
        $this->actingAs($this->admin)->get('/dashboard')->assertSeeInOrder([
            'id="dashboard-administration"',
            route('admin.system-users.index'), route('admin.site-admins.index'), route('admin.sites.index'),
            route('admin.manuals.index'), route('admin.multisite-clients.index'),
        ], false);
    });

    it('leaves the Administration section out for accounts without admin modules', function (): void {
        $client = User::factory()->create(['site' => $this->atlanta->id]);

        $this->actingAs($client)->get('/dashboard')->assertOk()->assertDontSee('id="dashboard-administration"', false)->assertSee(route('tools.index'));
    });
});
