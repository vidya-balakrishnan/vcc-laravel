<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\OpenAnswerDatabase;
use App\Models\Site;

it('reuses a site\'s OpenAnswer connection within a request instead of failing on the second lookup', function (): void {
    config(['database.connections.oa' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
    $site = Site::factory()->create(['oaDatabase' => ':memory:']);
    $openAnswer = app(OpenAnswerDatabase::class);

    $first = $openAnswer->for($site);
    $first->statement('CREATE TABLE probe (id INTEGER)');

    expect($openAnswer->for($site))->toBe($first);
});
