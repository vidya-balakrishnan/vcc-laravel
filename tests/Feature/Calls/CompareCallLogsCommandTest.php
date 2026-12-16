<?php

declare(strict_types=1);

use App\Models\Site;
use Tests\Support\CallDatabases;

it('needs a known site', function (): void {
    $this->artisan('calls:compare', ['site' => '999'])->expectsOutputToContain('No site with that number')->assertFailed();
});

it('reports when the .NET procedures cannot be run instead of crashing', function (): void {
    CallDatabases::create();
    Site::factory()->create([...CallDatabases::siteColumns(), 'siteNum' => '062']);

    $this->artisan('calls:compare', ['site' => '062'])->expectsOutputToContain('Could not run the comparison')->assertFailed();
});
