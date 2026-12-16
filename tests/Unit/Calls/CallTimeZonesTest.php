<?php

declare(strict_types=1);

use App\Domain\Calls\CallTimeZones;

it('labels zones with their standard UTC offset', function (): void {
    expect(CallTimeZones::label('US/Eastern'))->toBe('US/Eastern (UTC-05:00)')
        ->and(CallTimeZones::label('America/Phoenix'))->toBe('America/Phoenix (UTC-07:00)')
        ->and(CallTimeZones::label('Not/AZone'))->toBe('Not/AZone');
});

it('treats aliases of the same zone as the same zone', function (): void {
    expect(CallTimeZones::same('US/Eastern', 'America/New_York'))->toBeTrue()
        ->and(CallTimeZones::same('US/Eastern', 'US/Central'))->toBeFalse()
        ->and(CallTimeZones::same('us/eastern', 'US/Eastern'))->toBeTrue();
});

it('orders zones east to west', function (): void {
    expect(CallTimeZones::sort(['US/Pacific', 'US/Eastern', 'US/Central', 'US/Eastern']))
        ->toBe(['US/Eastern', 'US/Central', 'US/Pacific']);
});

it('converts wall-clock times between zones and leaves unknown zones alone', function (): void {
    expect(CallTimeZones::convert('2026-07-01 12:00:00', 'US/Eastern', 'US/Pacific')->format('Y-m-d H:i'))->toBe('2026-07-01 09:00')
        ->and(CallTimeZones::convert('2026-07-01 12:00:00', 'Bad/Zone', 'US/Pacific')->format('H:i'))->toBe('12:00');
});
