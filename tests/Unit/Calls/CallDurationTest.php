<?php

declare(strict_types=1);

use App\Domain\Calls\CallDuration;

it('formats call durations like .NET TimeSpan', function (int $seconds, string $expected): void {
    expect(CallDuration::clock($seconds))->toBe($expected);
})->with([
    [0, '00:00:00'],
    [75, '00:01:15'],
    [3_725, '01:02:05'],
    [-5, '00:00:00'],
]);

it('formats talk time like .NET FormatTalkTime', function (mixed $raw, string $expected): void {
    expect(CallDuration::talk($raw))->toBe($expected);
})->with([
    [null, ''],
    ['', ''],
    ['-1', ''],
    ['75', '01:15'],
    [75.6, '01:15'],
    ['3725', '01:02:05'],
    ['00:04:10', '00:04:10'],
]);
