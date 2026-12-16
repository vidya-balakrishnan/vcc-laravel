<?php

declare(strict_types=1);

namespace App\Application\DTOs\Calls;

use App\Domain\Calls\CallKind;
use DateTimeImmutable;

/**
 * A row of the call log (.NET getCallLogs_Result plus the extras loadCalls looked up per row).
 */
final readonly class CallRecord
{
    public function __construct(
        public ?string $callId,
        public string $displayId,
        public string $accountNumber,
        public string $accountName,
        public string $agent,
        public string $did,
        public string $callerId,
        public DateTimeImmutable $start,
        public DateTimeImmutable $end,
        public CallKind $kind,
        public ?int $messageId,
        public bool $hasRecording,
        public bool $hasSegments,
        public bool $hasChildren,
        public string $talkTime,
    ) {}

    public function durationSeconds(): int
    {
        return max(0, $this->end->getTimestamp() - $this->start->getTimestamp());
    }

    /**
     * The same call with both times passed through $shift (a time-zone conversion).
     *
     * @param  callable(DateTimeImmutable): DateTimeImmutable  $shift
     */
    public function shifted(callable $shift): self
    {
        return new self(
            $this->callId,
            $this->displayId,
            $this->accountNumber,
            $this->accountName,
            $this->agent,
            $this->did,
            $this->callerId,
            $shift($this->start),
            $shift($this->end),
            $this->kind,
            $this->messageId,
            $this->hasRecording,
            $this->hasSegments,
            $this->hasChildren,
            $this->talkTime,
        );
    }
}
