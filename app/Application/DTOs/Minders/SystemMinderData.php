<?php

declare(strict_types=1);

namespace App\Application\DTOs\Minders;

use App\Domain\Minders\MinderFrequency;
use DateTimeImmutable;

/**
 * A system minder as entered, with times already converted to UTC.
 */
final readonly class SystemMinderData
{
    /**
     * @param  list<string>  $emails
     * @param  list<string>  $days
     */
    public function __construct(
        public string $name,
        public array $emails,
        public string $announcement,
        public DateTimeImmutable $start,
        public ?DateTimeImmutable $end,
        public MinderFrequency $frequency,
        public int $repeatHours,
        public array $days,
        public bool $active,
    ) {}
}
