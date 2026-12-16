<?php

declare(strict_types=1);

use App\Models\Site;
use App\Models\User;
use Tests\Support\MinderDatabases;

beforeEach(function (): void {
    config(['vcc.minders.write_enabled' => true]);
    $this->site = Site::factory()->create();
    $this->admin = User::factory()->siteAdmin()->create(['site' => $this->site->id]);

    $this->oa = MinderDatabases::message($this->site)
        ->account(5, '1001', 'Acme Plumbing')->account(6, '2002', 'Other Co')->account(7, '3003', 'Closed', deleted: 1)
        ->did(50, 5, 'Acme Main', '+18005550100')->did(51, 5, 'Acme After Hours', '8005550101')
        ->did(52, 5, 'Old line', '8005550102', status: 0)->did(60, 6, 'Other Main', '8005550200')
        ->callType(500, 50, 'Service request')->callType(501, 50, 'Emergency')->callType(502, 50, 'Retired', deleted: 1)->callType(600, 60, 'Other type')
        ->contact(700, 50, 'Dana Whitfield', 'Email', 'dana@example.com')->contact(701, 50, 'Dana Whitfield', 'Cell', '4045550111', 7000)
        ->contact(800, 60, 'Someone Else', 'Email', 'else@example.com');
});

describe('access (.NET Minders/Message)', function (): void {
    it('is for admins only', function (): void {
        $client = User::factory()->create(['site' => $this->site->id]);

        $this->actingAs($client)->get('/minders/message')->assertForbidden();
        $this->actingAs($client)->post('/minders/message', ['did' => 50, 'call_type' => 500, 'contact' => 700, 'minutes' => 10])->assertForbidden();
    });

    it('shows the Minders menu to admins', function (): void {
        $this->actingAs($this->admin)->get('/minders')->assertOk()->assertSee('Message minders')->assertSee('System minders');
    });
});

describe('browsing accounts, DIDs and minders', function (): void {
    it('lists the site\'s active OpenAnswer accounts', function (): void {
        $this->actingAs($this->admin)->get('/minders/message')->assertOk()
            ->assertSeeInOrder(['1001 - Acme Plumbing', '2002 - Other Co'])->assertDontSee('Closed');
    });

    it('lists an account\'s active DIDs with formatted numbers (.NET loadDIDs)', function (): void {
        $this->actingAs($this->admin)->get('/minders/message?account=5')->assertOk()
            ->assertSeeInOrder(['Acme After Hours', '(800) 555-0101', 'Acme Main', '(800) 555-0100'])
            ->assertDontSee('Old line')->assertDontSee('Other Main');
    });

    it('lists the minders of a DID with call type, contact and minutes (.NET loadMinders)', function (): void {
        $this->oa->minder(5, 50, 501, 701, 15);

        $this->actingAs($this->admin)->get('/minders/message?account=5&did=50')->assertOk()
            ->assertSee('Emergency')->assertSee('Dana Whitfield')->assertSee('Cell - 4045550111')->assertSee('15 min');
    });

    it('ignores a DID that does not belong to the chosen account', function (): void {
        $this->actingAs($this->admin)->get('/minders/message?account=5&did=60')->assertOk()->assertDontSee('Other Main');
    });
});

describe('saving (.NET saveMinder / deleteMinder)', function (): void {
    it('offers the DID\'s call types and contacts', function (): void {
        $this->actingAs($this->admin)->get('/minders/message/create?did=50')->assertOk()
            ->assertSee('Acme Plumbing')->assertSee('Service request')->assertSee('Emergency')->assertDontSee('Retired')
            ->assertSee('Dana Whitfield - Email - dana@example.com')->assertDontSee('else@example.com');
    });

    it('adds a minder for the DID\'s account', function (): void {
        $this->actingAs($this->admin)->post('/minders/message', ['did' => 50, 'call_type' => 500, 'contact' => 700, 'minutes' => 10])
            ->assertRedirect('/minders/message?account=5&did=50');

        expect($this->oa->minders())->toHaveCount(1)
            ->and($this->oa->minders()[0])->toMatchArray(['account' => 5, 'did' => 50, 'callType' => 500, 'contact' => 700, 'minutes' => 10]);
    });

    it('validates the call type, contact and minutes against the DID', function (array $change, string $field): void {
        $this->actingAs($this->admin)->post('/minders/message', [...['did' => 50, 'call_type' => 500, 'contact' => 700, 'minutes' => 10], ...$change])
            ->assertSessionHasErrors($field);
    })->with([
        'call type of another DID' => [['call_type' => 600], 'call_type'],
        'contact of another DID' => [['contact' => 800], 'contact'],
        'no minutes' => [['minutes' => ''], 'minutes'],
        'too many minutes' => [['minutes' => 1000], 'minutes'],
    ]);

    it('rejects a duplicate minder', function (): void {
        $this->oa->minder(5, 50, 500, 700, 5);

        $this->actingAs($this->admin)->post('/minders/message', ['did' => 50, 'call_type' => 500, 'contact' => 700, 'minutes' => 10])
            ->assertSessionHasErrors('call_type');
        expect($this->oa->minders())->toHaveCount(1);
    });

    it('edits and deletes a minder', function (): void {
        $id = $this->oa->minder(5, 50, 500, 700, 5);

        $this->actingAs($this->admin)->get("/minders/message/{$id}/edit")->assertOk()->assertSee('Acme Main');
        $this->actingAs($this->admin)->put("/minders/message/{$id}", ['call_type' => 501, 'contact' => 701, 'minutes' => 20])
            ->assertRedirect('/minders/message?account=5&did=50');
        expect($this->oa->minders()[0])->toMatchArray(['callType' => 501, 'contact' => 701, 'minutes' => 20]);

        $this->actingAs($this->admin)->delete("/minders/message/{$id}")->assertRedirect('/minders/message?account=5&did=50');
        expect($this->oa->minders())->toBe([]);
    });

    it('treats minders of DIDs outside this OpenAnswer database as not found', function (): void {
        $id = $this->oa->minder(9, 999, 500, 700, 5);

        $this->actingAs($this->admin)->get("/minders/message/{$id}/edit")->assertNotFound();
        $this->actingAs($this->admin)->delete("/minders/message/{$id}")->assertNotFound();
    });

    it('is read-only unless writes are enabled', function (): void {
        config(['vcc.minders.write_enabled' => false]);

        $this->actingAs($this->admin)->get('/minders/message?account=5&did=50')->assertSee('Minders are read-only on this server');
        $this->actingAs($this->admin)->post('/minders/message', ['did' => 50, 'call_type' => 500, 'contact' => 700, 'minutes' => 10])
            ->assertSessionHasErrors('minders');
        expect($this->oa->minders())->toBe([]);
    });

    it('explains when the OpenAnswer server cannot be reached', function (): void {
        $this->site->forceFill(['oaDatabase' => '/nonexistent/dir/oa.sqlite'])->save();
        Illuminate\Support\Facades\DB::purge("oa_site_{$this->site->id}");

        $this->actingAs($this->admin)->get('/minders/message')->assertOk()->assertSee('could not be reached');
    });
});
