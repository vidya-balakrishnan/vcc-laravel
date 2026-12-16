<?php

declare(strict_types=1);

namespace App\Application\DTOs\Minders;

/**
 * A message minder (vcc_minders.message_minders): email a contact when a message of a
 * call type on a DID waits longer than a number of minutes.
 */
final readonly class MessageMinder
{
    public function __construct(
        public int $id,
        public int $accountId,
        public int $didId,
        public int $callTypeId,
        public int $contactId,
        public int $minutes,
        public string $callType = '',
        public string $contactName = '',
        public string $contactDetail = '',
    ) {}
}
