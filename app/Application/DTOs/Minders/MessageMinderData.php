<?php

declare(strict_types=1);

namespace App\Application\DTOs\Minders;

final readonly class MessageMinderData
{
    public function __construct(
        public int $callTypeId,
        public int $contactId,
        public int $minutes,
    ) {}
}
