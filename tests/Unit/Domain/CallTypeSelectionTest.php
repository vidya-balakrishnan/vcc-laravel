<?php

declare(strict_types=1);

use App\Domain\Users\CallTypeSelection;

it('decodes the legacy "account:callTypeId|..." format', function (): void {
    $selection = CallTypeSelection::fromLegacy('1344:13649|1344:13663|bad|2001:x|2001:7');

    expect($selection->values())->toBe(['1344:13649', '1344:13663', '2001:7'])
        ->and($selection->toLegacy())->toBe('1344:13649|1344:13663|2001:7')
        ->and($selection->accountNumbers())->toBe(['1344', '2001']);
});

it('builds values from account and id', function (): void {
    expect(CallTypeSelection::value('USS-Consumer Line', 15))->toBe('USS-Consumer Line:15')
        ->and(CallTypeSelection::fromLegacy(null)->isEmpty())->toBeTrue()
        ->and(CallTypeSelection::fromLegacy('')->toLegacy())->toBeNull();
});
