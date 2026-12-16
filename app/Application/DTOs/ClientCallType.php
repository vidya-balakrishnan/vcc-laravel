<?php

declare(strict_types=1);

namespace App\Application\DTOs;

/**
 * A call type of a client account (OA ccact_calltypes).
 */
final readonly class ClientCallType
{
    public function __construct(
        public int $id,
        public string $title,
    ) {}
}
