<?php

declare(strict_types=1);

use App\Domain\Calls\CallSearchTerm;

it('treats ordinary text as a text search', function (): void {
    $term = CallSearchTerm::parse('  5551234 ');

    expect($term->text)->toBe('5551234')->and($term->window)->toBeNull();
});

it('treats a blank search as no search', function (): void {
    expect(CallSearchTerm::parse('   ')->isEmpty())->toBeTrue()
        ->and(CallSearchTerm::parse(null)->isEmpty())->toBeTrue();
});

it('turns a typed date or time into a time window, as .NET intended', function (string $input, string $from, string $to): void {
    $term = CallSearchTerm::parse($input);

    expect($term->text)->toBeNull()
        ->and($term->window?->from->format('Y-m-d H:i:s'))->toBe($from)
        ->and($term->window?->to->format('Y-m-d H:i:s'))->toBe($to);
})->with([
    'a day' => ['12/01/2026', '2026-12-01 00:00:00', '2026-12-02 00:00:00'],
    'ISO day' => ['2026-12-01', '2026-12-01 00:00:00', '2026-12-02 00:00:00'],
    'an hour' => ['12/01/2026 2:00 PM', '2026-12-01 14:00:00', '2026-12-01 15:00:00'],
    'a minute' => ['2026-12-01 14:35', '2026-12-01 14:35:00', '2026-12-01 14:36:00'],
]);

it('does not mistake numbers for dates', function (string $input): void {
    expect(CallSearchTerm::parse($input)->text)->toBe($input);
})->with(['2026', '12/01', '13/45/2026', '8005551234']);
