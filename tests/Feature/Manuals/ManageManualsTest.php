<?php

declare(strict_types=1);

use App\Domain\Manuals\ManualAudience;
use App\Domain\Users\SystemPermission;
use App\Models\Manual;
use App\Models\ManualCategory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('manuals');
    $this->manager = User::factory()->systemAdmin()->withPermissions(SystemPermission::ManageManuals)->create();
    $this->guides = ManualCategory::factory()->create(['catName' => 'Guides', 'sort' => 1]);
    $this->billing = ManualCategory::factory()->create(['catName' => 'Billing', 'sort' => 2]);
});

function pdf(string $name = 'guide.pdf', int $kb = 120): UploadedFile
{
    return UploadedFile::fake()->create($name, $kb, 'application/pdf');
}

function validManual(ManualCategory $category, array $overrides = []): array
{
    return [
        'name' => 'Client Portal Guide',
        'description' => 'How clients use the portal.',
        'type' => (string) ManualAudience::Client->value,
        'category' => (string) $category->anID,
        'docFile' => pdf(),
        ...$overrides,
    ];
}

describe('access', function (): void {
    it('requires the Manage Manuals permission', function (): void {
        $this->actingAs(User::factory()->systemAdmin()->create())->get('/admin/manuals')->assertForbidden();
        $this->actingAs(User::factory()->siteAdmin()->create(['manuals' => true]))->get('/admin/manuals')->assertForbidden();
        $this->actingAs($this->manager)->get('/admin/manuals')->assertOk();
        $this->actingAs($this->manager)->get('/admin/manual-categories')->assertOk();
    });
});

describe('manuals', function (): void {
    it('lists manuals grouped by category in category order', function (): void {
        Manual::factory()->create(['name' => 'Billing Basics', 'category' => $this->billing->anID]);
        Manual::factory()->create(['name' => 'Portal Guide', 'category' => $this->guides->anID]);

        $this->actingAs($this->manager)->get('/admin/manuals')
            ->assertOk()
            ->assertSeeInOrder(['Guides', 'Portal Guide', 'Billing', 'Billing Basics']);
    });

    it('uploads a PDF under a safe, unique file name', function (): void {
        Storage::disk('manuals')->put('Client_Portal_Guide.pdf', 'existing file of another manual');
        Manual::factory()->create(['fileName' => 'Client_Portal_Guide.pdf']);

        $this->actingAs($this->manager)->post('/admin/manuals', validManual($this->guides))
            ->assertRedirect()->assertSessionHas('status');

        $manual = Manual::query()->where('name', 'Client Portal Guide')->sole();

        expect($manual->fileName)->toBe('Client_Portal_Guide_2.pdf')
            ->and($manual->type)->toBe(ManualAudience::Client)
            ->and($manual->category)->toBe($this->guides->anID)
            ->and(Storage::disk('manuals')->get('Client_Portal_Guide.pdf'))->toBe('existing file of another manual');
        Storage::disk('manuals')->assertExists('Client_Portal_Guide_2.pdf');
    });

    it('keeps apostrophes instead of rewriting them to backticks like .NET did', function (): void {
        $this->actingAs($this->manager)->post('/admin/manuals', validManual($this->guides, ['name' => "Agent's Handbook"]));

        expect(Manual::query()->sole()->name)->toBe("Agent's Handbook")
            ->and(Manual::query()->sole()->fileName)->toBe('Agent_s_Handbook.pdf');
    });

    it('only accepts PDF files (.NET saved any file type into the web root)', function (UploadedFile $file): void {
        $this->actingAs($this->manager)->post('/admin/manuals', validManual($this->guides, ['docFile' => $file]))
            ->assertSessionHasErrors('docFile');

        expect(Manual::query()->count())->toBe(0);
    })->with([
        'aspx page' => fn() => UploadedFile::fake()->create('shell.aspx', 1, 'text/plain'),
        'html' => fn() => UploadedFile::fake()->create('page.html', 1, 'text/html'),
        'too large' => fn() => pdf('big.pdf', 30_000),
    ]);

    it('validates the details', function (array $input, string $field): void {
        $this->actingAs($this->manager)->post('/admin/manuals', validManual($this->guides, $input))
            ->assertSessionHasErrors($field);
    })->with([
        'missing name' => [['name' => ''], 'name'],
        'unknown audience' => [['type' => '9'], 'type'],
        'unknown category' => [['category' => '999'], 'category'],
        'missing file' => [['docFile' => null], 'docFile'],
    ]);

    it('replaces the file on edit and removes the old one', function (): void {
        Storage::disk('manuals')->put('Old_Guide.pdf', 'old');
        $manual = Manual::factory()->create(['name' => 'Old Guide', 'fileName' => 'Old_Guide.pdf', 'category' => $this->guides->anID]);

        $this->actingAs($this->manager)->put("/admin/manuals/{$manual->anID}", validManual($this->billing, ['name' => 'New Guide', 'type' => '3']))
            ->assertRedirect('/admin/manuals');

        $manual = $manual->fresh();
        expect($manual?->name)->toBe('New Guide')
            ->and($manual?->type)->toBe(ManualAudience::Both)
            ->and($manual?->category)->toBe($this->billing->anID)
            ->and($manual?->fileName)->toBe('New_Guide.pdf');
        Storage::disk('manuals')->assertMissing('Old_Guide.pdf');
        Storage::disk('manuals')->assertExists('New_Guide.pdf');
    });

    it('keeps the file when editing without a new upload', function (): void {
        $manual = Manual::factory()->create(['fileName' => 'Keep.pdf']);

        $this->actingAs($this->manager)->put("/admin/manuals/{$manual->anID}", validManual($this->guides, ['docFile' => null]))
            ->assertSessionHasNoErrors();

        expect($manual->fresh()?->fileName)->toBe('Keep.pdf');
    });

    it('deletes the manual and its file', function (): void {
        Storage::disk('manuals')->put('Gone.pdf', 'x');
        $manual = Manual::factory()->create(['fileName' => 'Gone.pdf']);

        $this->actingAs($this->manager)->delete("/admin/manuals/{$manual->anID}")->assertRedirect('/admin/manuals');

        expect($manual->fresh())->toBeNull();
        Storage::disk('manuals')->assertMissing('Gone.pdf');
    });
});

describe('viewing a manual file', function (): void {
    it('applies the .NET ViewDoc audience rules', function (string $kind, array $visible): void {
        $user = match ($kind) {
            'client' => User::factory()->create(),
            'site admin' => User::factory()->siteAdmin()->create(),
            'system admin' => User::factory()->systemAdmin()->create(),
        };

        foreach (ManualAudience::cases() as $audience) {
            Storage::disk('manuals')->put("doc{$audience->value}.pdf", '%PDF-1.4');
            $manual = Manual::factory()->create(['type' => $audience, 'fileName' => "doc{$audience->value}.pdf"]);

            $response = $this->actingAs($user)->get("/manuals/{$manual->anID}");

            in_array($audience, $visible, true)
                ? $response->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Content-Type-Options', 'nosniff')
                : $response->assertForbidden();
        }
    })->with([
        ['client', [ManualAudience::Client, ManualAudience::Both]],
        ['site admin', [ManualAudience::Internal, ManualAudience::Both]],
        ['system admin', [ManualAudience::Internal, ManualAudience::Both, ManualAudience::Leadership]],
    ]);

    it('lets manual managers preview every manual, whatever its audience', function (): void {
        Storage::disk('manuals')->put('clients.pdf', '%PDF-1.4');
        $manual = Manual::factory()->create(['type' => ManualAudience::Client, 'fileName' => 'clients.pdf']);

        $this->actingAs($this->manager)->get("/manuals/{$manual->anID}")->assertOk();
    });

    it('requires a login and a file on disk', function (): void {
        $manual = Manual::factory()->create(['type' => ManualAudience::Both, 'fileName' => 'missing.pdf']);

        $this->get("/manuals/{$manual->anID}")->assertRedirect('/login');
        $this->actingAs($this->manager)->get("/manuals/{$manual->anID}")->assertNotFound();
    });
});

describe('categories', function (): void {
    it('lists categories in their sort order with manual counts', function (): void {
        Manual::factory()->count(2)->create(['category' => $this->billing->anID]);

        $this->actingAs($this->manager)->get('/admin/manual-categories')
            ->assertOk()->assertSeeInOrder(['Guides', 'Billing', '2 manuals']);
    });

    it('adds a category at the end', function (): void {
        $this->actingAs($this->manager)->post('/admin/manual-categories', ['catName' => 'Training'])->assertRedirect('/admin/manual-categories');

        expect(ManualCategory::query()->where('catName', 'Training')->sole()->sort)->toBe(3);
    });

    it('adds the first category even when none exist (.NET crashed)', function (): void {
        ManualCategory::query()->delete();

        $this->actingAs($this->manager)->post('/admin/manual-categories', ['catName' => 'First']);

        expect(ManualCategory::query()->sole()->sort)->toBe(1);
    });

    it('renames a category and rejects duplicates', function (): void {
        $this->actingAs($this->manager)->put("/admin/manual-categories/{$this->guides->anID}", ['catName' => 'User Guides'])->assertSessionHasNoErrors();
        $this->actingAs($this->manager)->put("/admin/manual-categories/{$this->guides->anID}", ['catName' => 'billing'])->assertSessionHasErrors('catName');

        expect($this->guides->fresh()?->catName)->toBe('User Guides');
    });

    it('moves a category up or down', function (): void {
        $this->actingAs($this->manager)->post("/admin/manual-categories/{$this->billing->anID}/move", ['direction' => 'up'])->assertRedirect();

        expect(ManualCategory::query()->orderBy('sort')->pluck('catName')->all())->toBe(['Billing', 'Guides']);
    });

    it('refuses to delete a category that still has manuals', function (): void {
        Manual::factory()->create(['category' => $this->guides->anID]);

        $this->actingAs($this->manager)->delete("/admin/manual-categories/{$this->guides->anID}")->assertSessionHasErrors('category');
        $this->actingAs($this->manager)->delete("/admin/manual-categories/{$this->billing->anID}")->assertSessionHasNoErrors();

        expect($this->guides->fresh())->not->toBeNull()->and($this->billing->fresh())->toBeNull();
    });
});
