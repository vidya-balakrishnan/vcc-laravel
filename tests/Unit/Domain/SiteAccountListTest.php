<?php

declare(strict_types=1);

use App\Domain\Users\SiteAccount;
use App\Domain\Users\SiteAccountList;

it('decodes the legacy parallel siteList/account columns into pairs', function (): void {
    $list = SiteAccountList::fromLegacy('6,28,5', 'TAC-5735,19152963119,USS-Consumer Line');

    expect($list->pairs())->toEqual([
        new SiteAccount(6, 'TAC-5735'),
        new SiteAccount(28, '19152963119'),
        new SiteAccount(5, 'USS-Consumer Line'),
    ])->and($list->firstSiteId())->toBe(6);
});

it('ignores blanks, non-numeric site ids, unpaired entries and duplicates', function (): void {
    $list = SiteAccountList::fromLegacy(' 6 , x, 7, 6,9', 'A , B ,C,A');

    expect($list->pairs())->toEqual([new SiteAccount(6, 'A'), new SiteAccount(7, 'C')]);
});

it('encodes back to the legacy columns', function (): void {
    $list = new SiteAccountList([new SiteAccount(24, 'DDH3170'), new SiteAccount(16, 'TAG4810')]);

    expect($list->toLegacy())->toBe(['siteList' => '24,16', 'account' => 'DDH3170,TAG4810'])
        ->and($list->accountNumbers())->toBe(['DDH3170', 'TAG4810'])
        ->and($list->siteIds())->toBe([24, 16]);
});

it('handles empty values', function (): void {
    expect(SiteAccountList::fromLegacy(null, null)->isEmpty())->toBeTrue()
        ->and(SiteAccountList::fromLegacy('', '')->firstSiteId())->toBeNull();
});

it('lists the accounts paired with one site', function (): void {
    $list = SiteAccountList::fromLegacy('6,7,6', 'A,B,C');

    expect($list->accountsAt(6))->toBe(['A', 'C'])
        ->and($list->accountsAt(9))->toBe([]);
});
