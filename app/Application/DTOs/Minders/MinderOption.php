<?php

declare(strict_types=1);

namespace App\Application\DTOs\Minders;

/**
 * A call type or contact that can be picked for a message minder.
 */
final readonly class MinderOption
{
    public function __construct(
        public int $id,
        public string $label,
        public string $group = '',
    ) {}
}
