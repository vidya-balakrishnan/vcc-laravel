<?php

declare(strict_types=1);

use App\Domain\OnCall\DayRange;
use App\Domain\OnCall\EditLog;
use App\Domain\OnCall\TwoWaySms;
use App\Domain\OnCall\Weekday;

describe('DayRange (.NET saveList type 4 / GetDayRangeText)', function (): void {
    it('stores day and HHMM as one number', function (): void {
        expect((new DayRange(Weekday::Friday, '17:00', Weekday::Saturday, '08:30'))->stored())->toBe([51700, 60830]);
    });

    it('adds 7 to an end day earlier in the week', function (): void {
        expect((new DayRange(Weekday::Friday, '17:00', Weekday::Monday, '08:00'))->stored())->toBe([51700, 80800]);
    });

    it('keeps a same-day end as is, as .NET did', function (): void {
        expect((new DayRange(Weekday::Monday, '18:00', Weekday::Monday, '06:00'))->stored())->toBe([11800, 10600]);
    });

    it('reads stored numbers back', function (): void {
        $range = DayRange::fromStored(51700, 80800);

        expect($range)->not->toBeNull()
            ->and($range?->startDay)->toBe(Weekday::Friday)->and($range?->startTime)->toBe('17:00')
            ->and($range?->endDay)->toBe(Weekday::Monday)->and($range?->endTime)->toBe('08:00')
            ->and($range?->description())->toBe('Friday 5:00 PM - Monday 8:00 AM');
    });

    it('reads midnight starts', function (): void {
        expect(DayRange::fromStored(10000, 72355)?->description())->toBe('Monday 12:00 AM - Sunday 11:55 PM');
    });

    it('ignores numbers it cannot read', function (int $start, int $end): void {
        expect(DayRange::fromStored($start, $end))->toBeNull();
    })->with([[0, 0], [91700, 10800], [12500, 10800], [17, 10800]]);
});

describe('TwoWaySms (.NET saveEmployee carrier rule)', function (): void {
    it('prefixes the DID and appends the 2-way SMS address', function (): void {
        expect(TwoWaySms::address('4045550111', '+18005550100', 'abc.2waysms.answernet.com'))
            ->toBe('8005550100_4045550111@abc.2waysms.answernet.com');
    });

    it('does not prefix twice', function (string $contact): void {
        expect(TwoWaySms::address($contact, '+18005550100', '2waysms.answernet.com'))->toBe('8005550100_4045550111@2waysms.answernet.com');
    })->with(['8005550100_4045550111', '8005550100_4045550111@2waysms.answernet.com']);

    it('keeps a contact that already has a prefix', function (): void {
        expect(TwoWaySms::address('123_4045550111', '8005550100', '2waysms.answernet.com'))->toBe('123_4045550111@2waysms.answernet.com');
    });

    it('only applies to 2-way SMS carriers', function (): void {
        expect(TwoWaySms::applies('2waysms.answernet.com'))->toBeTrue()
            ->and(TwoWaySms::applies('vtext.com'))->toBeFalse();
    });
});

describe('EditLog (ccact_accounts_edits.description)', function (): void {
    it('is the PHP-serialized "Portal Edit" format OpenAnswer reads', function (): void {
        $text = '<br>Changed by: dana<br>Name: Café';

        expect(EditLog::description($text))
            ->toBe('a:3:{s:5:"label";a:1:{i:0;s:11:"Portal Edit";}s:10:"old_values";a:1:{i:0;s:0:"";}s:10:"new_values";a:1:{i:0;s:' . strlen($text) . ':"' . $text . '";}}')
            ->and(unserialize(EditLog::description($text)))->toBe(['label' => ['Portal Edit'], 'old_values' => [''], 'new_values' => [$text]]);
    });
});
