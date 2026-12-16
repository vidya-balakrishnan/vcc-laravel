<?php

declare(strict_types=1);

namespace App\Application\DTOs\OnCall;

use App\Domain\OnCall\ContactType;

/**
 * A submitted contact: $id is null for a new one.
 */
final readonly class ContactData
{
    public function __construct(
        public ?int $id,
        public ContactType $type,
        public string $contact,
        public string $ext = '',
        public ?int $carrierId = null,
    ) {}
}
