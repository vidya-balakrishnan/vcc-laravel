<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Contracts\CallMessages;
use App\Application\DTOs\Calls\CallMessage;
use App\Exceptions\CallLogUnavailableException;
use App\Models\Site;

/**
 * In-memory replacement for the sites' live OpenAnswer databases.
 */
final class FakeCallMessages implements CallMessages
{
    /** @var array<int, CallMessage> */
    private array $messages = [];

    private bool $available = true;

    public function add(CallMessage $message): self
    {
        $this->messages[$message->id] = $message;

        return $this;
    }

    public function unavailable(): self
    {
        $this->available = false;

        return $this;
    }

    public function find(Site $site, int $messageId): ?CallMessage
    {
        if (! $this->available) {
            throw new CallLogUnavailableException('OpenAnswer is unavailable.');
        }

        return $this->messages[$messageId] ?? null;
    }
}
