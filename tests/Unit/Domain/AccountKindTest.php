<?php

declare(strict_types=1);

use App\Domain\Users\AccountKind;
use App\Domain\Users\UserType;

it('classifies legacy accounts', function (?UserType $type, ?bool $multiSite, ?AccountKind $kind): void {
    expect(AccountKind::of($type, $multiSite))->toBe($kind);
})->with([
    [UserType::SystemAdmin, null, AccountKind::SystemAdmin],
    [UserType::SiteAdmin, true, AccountKind::SiteAdmin],
    [UserType::Client, true, AccountKind::MultisiteClient],
    [UserType::Client, false, AccountKind::Client],
    [UserType::Client, null, AccountKind::Client],
    [null, null, null],
]);
