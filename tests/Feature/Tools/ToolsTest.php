<?php

declare(strict_types=1);

use App\Domain\Manuals\ManualAudience;
use App\Models\Manual;
use App\Models\ManualCategory;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $site = Site::factory()->create();
    $this->systemAdmin = User::factory()->systemAdmin()->create(['site' => $site->id]);
    $this->siteAdmin = User::factory()->siteAdmin()->create(['site' => $site->id]);
    $this->client = User::factory()->create(['site' => $site->id, 'account' => '1001']);
});

describe('Tools menu (.NET Tools/Index)', function (): void {
    it('requires a login', function (): void {
        $this->get('/tools')->assertRedirect('/login');
    });

    it('shows admins every tool, with the not-yet-migrated ones linking to the legacy portal', function (): void {
        config(['vcc.legacy_url' => 'https://legacy.example.test']);

        $this->actingAs($this->siteAdmin)->get('/tools')->assertOk()
            ->assertSee('Manuals')->assertSee('Training videos')->assertSee('VCQ monitors')
            ->assertSee('PAA upload')->assertSee('https://legacy.example.test/PaaUpload', false)
            ->assertSee('Clear agent call')->assertSee('https://legacy.example.test/ClearAgentCall', false);
    });

    it('shows clients only the manuals', function (): void {
        $this->actingAs($this->client)->get('/tools')->assertOk()
            ->assertSee('Manuals')->assertDontSee('Training videos')->assertDontSee('PAA upload');
    });

    it('appears in the navigation for everyone', function (): void {
        $this->actingAs($this->client)->get('/dashboard')->assertSee('href="' . url('/tools') . '"', false);
    });
});

describe('Manuals list (.NET Tools/Manuals)', function (): void {
    beforeEach(function (): void {
        $first = ManualCategory::factory()->create(['catName' => 'Getting started', 'sort' => 1]);
        $second = ManualCategory::factory()->create(['catName' => 'Reporting', 'sort' => 2]);
        ManualCategory::factory()->create(['catName' => 'Empty category', 'sort' => 3]);

        foreach (ManualAudience::cases() as $audience) {
            Manual::factory()->create(['name' => "{$audience->label()} guide", 'type' => $audience, 'category' => $first->anID]);
        }

        Manual::factory()->create(['name' => 'Report basics', 'type' => ManualAudience::Both, 'category' => $second->anID]);
    });

    it('lists each account only the manuals it may open, by category', function (User $user, array $visible, array $hidden): void {
        $response = $this->actingAs($user)->get('/tools/manuals')->assertOk()
            ->assertSeeInOrder(['Getting started', 'Reporting'])
            ->assertDontSee('Empty category');

        foreach ($visible as $name) {
            $response->assertSee($name);
        }

        foreach ($hidden as $name) {
            $response->assertDontSee($name);
        }
    })->with([
        'client' => [fn() => $this->client, ['Clients guide', 'Everyone guide'], ['Internal guide', 'Leadership guide']],
        'site admin' => [fn() => $this->siteAdmin, ['Internal guide', 'Everyone guide'], ['Clients guide', 'Leadership guide']],
        'system admin' => [fn() => $this->systemAdmin, ['Internal guide', 'Everyone guide', 'Leadership guide'], ['Clients guide']],
    ]);

    it('links each manual to the PDF viewer', function (): void {
        $manual = Manual::query()->where('name', 'Clients guide')->sole();

        $this->actingAs($this->client)->get('/tools/manuals')->assertSee(route('manuals.open', $manual), false);
    });
});

describe('Training videos (.NET Tools/Videos)', function (): void {
    beforeEach(function (): void {
        Storage::fake('videos');
        Storage::disk('videos')->put('Motion.webm', str_repeat('V', 1000));
    });

    it('is for admins only', function (): void {
        $this->actingAs($this->client)->get('/tools/videos')->assertForbidden();
        $this->actingAs($this->client)->get('/tools/videos/motion')->assertForbidden();
    });

    it('lists the six training videos', function (): void {
        $this->actingAs($this->siteAdmin)->get('/tools/videos')->assertOk()
            ->assertSee('XCally Motion')->assertSee('Agent training')->assertSee('OpenAnswer')
            ->assertSee('VCC Portal reporting')->assertSee('Message minders')->assertSee('Text-based channels');
    });

    it('streams a video with seeking support', function (): void {
        $this->actingAs($this->siteAdmin)->get('/tools/videos/motion')->assertOk()->assertHeader('Content-Type', 'video/webm');

        $this->actingAs($this->siteAdmin)->withHeader('Range', 'bytes=0-99')->get('/tools/videos/motion')
            ->assertStatus(206)->assertHeader('Content-Length', '100');
    });

    it('explains a missing file and rejects unknown videos', function (): void {
        $this->actingAs($this->siteAdmin)->get('/tools/videos/open-answer')->assertNotFound()->assertSee('not available');
        $this->actingAs($this->siteAdmin)->get('/tools/videos/../../.env')->assertNotFound();
    });
});

describe('VCQ monitors (.NET Tools/VCQMonitors)', function (): void {
    it('is for admins only', function (): void {
        $this->actingAs($this->client)->get('/tools/vcq-monitors')->assertForbidden();
        $this->actingAs($this->siteAdmin)->get('/tools/vcq-monitors')->assertOk()->assertSee('VCQ monitors');
    });
});
