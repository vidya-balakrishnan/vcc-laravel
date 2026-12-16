<?php

declare(strict_types=1);

use App\Application\Contracts\SecretCipher;
use App\Models\Site;
use App\Models\User;

beforeEach(function (): void {
    config(['services.pentaho.reports_url' => 'https://reporting.example.test:8080/']);
    $site = Site::factory()->create();
    $cipher = app(SecretCipher::class);

    $this->admin = User::factory()->siteAdmin()->create(['site' => $site->id, 'username' => 'sadmin', 'password' => $cipher->encrypt('Adm1n!pass')]);
    $this->client = User::factory()->create(['site' => $site->id, 'username' => 'client7', 'password' => $cipher->encrypt('Cl1ent&"pass'), 'reports' => true]);
});

describe('access (.NET Reports/Index)', function (): void {
    it('requires a login', function (): void {
        $this->get('/reports')->assertRedirect('/login');
        $this->post('/reports')->assertRedirect('/login');
    });

    it('needs the Reports permission for clients', function (): void {
        $this->client->update(['reports' => false]);

        $this->actingAs($this->client)->get('/reports')->assertForbidden();
        $this->actingAs($this->client)->post('/reports')->assertForbidden();
    });

    it('shows Reports in the navigation to admins and clients with the permission', function (): void {
        $link = 'href="' . url('/reports') . '"';

        $this->actingAs($this->admin)->get('/dashboard')->assertSee($link, false);
        $this->actingAs($this->client)->get('/dashboard')->assertSee($link, false);

        $this->client->update(['reports' => false]);
        $this->actingAs($this->client)->get('/dashboard')->assertDontSee($link, false);
    });
});

describe('signing in to Pentaho', function (): void {
    it('offers a button that opens reports in a new tab', function (): void {
        $this->actingAs($this->client)->get('/reports')->assertOk()
            ->assertSee('action="' . url('/reports') . '"', false)
            ->assertSee('target="_blank"', false)
            ->assertDontSee('Cl1ent');
    });

    it('posts the account to the Pentaho sign-in, on a page that is never cached or framed', function (): void {
        $response = $this->actingAs($this->client)->post('/reports')->assertOk();

        $response->assertSee('action="https://reporting.example.test:8080/pentaho/j_spring_security_check"', false)
            ->assertSee('name="j_username" value="client7"', false)
            ->assertSee('name="j_password" value="Cl1ent&amp;&quot;pass"', false)
            ->assertSee('name="locale" value="en_US"', false);

        expect($response->headers->get('Cache-Control'))->toContain('no-store')
            ->and($response->headers->get('X-Frame-Options'))->toBe('DENY')
            ->and($response->headers->get('Referrer-Policy'))->toBe('no-referrer');
    });

    it('only signs in from a form post, never from a link', function (): void {
        $this->actingAs($this->client)->get('/reports/open')->assertNotFound();
    });

    it('falls back to the Pentaho login page when the password cannot be used', function (): void {
        $this->client->forceFill(['password' => '$2y$04$notALegacyPasswordHashxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx'])->save();

        $this->actingAs($this->client)->post('/reports')->assertOk()
            ->assertDontSee('j_password', false)
            ->assertSee('https://reporting.example.test:8080/pentaho/Login', false);
    });

    it('explains when reporting is not configured', function (): void {
        config(['services.pentaho.reports_url' => '']);

        $this->actingAs($this->admin)->get('/reports')->assertOk()->assertSee('Reporting is not set up');
        $this->actingAs($this->admin)->post('/reports')->assertOk()->assertSee('Reporting is not set up');
    });
});
