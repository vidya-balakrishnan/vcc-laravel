<?php

declare(strict_types=1);

namespace App\Application\DTOs\Calls;

/**
 * Filters typed on the Calls page; dates are "Y-m-d\TH:i" in the chosen time zone.
 */
final readonly class CallFilters
{
    public const array PAGE_SIZES = [10, 25, 50, 100, 150, 200, 250];

    public function __construct(
        public ?string $account = null,
        public ?string $search = null,
        public ?string $from = null,
        public ?string $to = null,
        public ?string $timeZone = null,
        public int $page = 1,
        public int $perPage = 25,
    ) {}

    /**
     * @return array<string, int|string>
     */
    public function query(): array
    {
        return array_filter([
            'account' => $this->account,
            'search' => $this->search,
            'from' => $this->from,
            'to' => $this->to,
            'tz' => $this->timeZone,
            'per_page' => $this->perPage,
        ], static fn(mixed $value): bool => $value !== null && $value !== '');
    }

    public function isFiltered(): bool
    {
        return ($this->account ?? '') !== '' || ($this->search ?? '') !== '' || ($this->from ?? '') !== '';
    }
}
