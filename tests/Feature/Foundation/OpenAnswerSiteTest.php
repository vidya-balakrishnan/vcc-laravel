<?php

declare(strict_types=1);

use App\Models\Site;
use App\Models\User;

beforeEach(function (): void {
    $this->withOa = Site::factory()->create(['siteNum' => '062', 'siteName' => 'Atlanta']);
    $this->withoutOa = Site::factory()->withoutOpenAnswer()->create(['siteNum' => '996', 'siteName' => 'Motion only']);
    $this->admin = User::factory()->siteAdmin()->create(['site' => $this->withoutOa->id]);
});

describe('sites without an OpenAnswer database (.NET hid On-Call and Minders)', function (): void {
    it('knows whether a site has OpenAnswer', function (): void {
        expect($this->withOa->hasOpenAnswer())->toBeTrue()
            ->and($this->withoutOa->hasOpenAnswer())->toBeFalse()
            ->and(Site::factory()->make(['oaDatabase' => '  '])->hasOpenAnswer())->toBeFalse();
    });

    it('hides On-Call and Minders from the menu and the dashboard', function (): void {
        $this->actingAs($this->admin)->get('/dashboard')->assertOk()
            ->assertDontSee(route('on-call.index'))->assertDontSee(route('minders.index'))
            ->assertSee(route('calls.index'))->assertSee(route('tools.index'));
    });

    it('shows them again on a site that has OpenAnswer', function (): void {
        $this->admin->forceFill(['site' => $this->withOa->id])->save();

        $this->actingAs($this->admin)->get('/dashboard')->assertSee(route('on-call.index'))->assertSee(route('minders.index'));
    });

    it('explains that the site has no OpenAnswer when the pages are opened directly', function (string $url): void {
        $this->actingAs($this->admin)->get($url)->assertNotFound()
            ->assertSee('996 - Motion only')->assertSee('does not use OpenAnswer')->assertSee('data-site-current', false);
    })->with(['/on-call', '/on-call/employees/create?did=1', '/minders', '/minders/message', '/minders/system', '/minders/system/create']);

    it('refuses changes too', function (): void {
        $this->actingAs($this->admin)->post('/minders/system', ['name' => 'x'])->assertNotFound();
        $this->actingAs($this->admin)->post('/on-call/lists', ['did' => 1, 'title' => 'x', 'type' => '1'])->assertNotFound();
    });
});
