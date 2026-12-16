<?php

declare(strict_types=1);

namespace App\Application\Actions\Minders;

use App\Application\Contracts\MessageMinders;
use App\Application\DTOs\Minders\MessageMinder;
use App\Application\DTOs\Minders\MessageMinderData;
use App\Application\DTOs\Minders\MinderDid;
use App\Exceptions\DuplicateMinderException;
use App\Exceptions\MindersReadOnlyException;
use App\Models\Site;

/**
 * Adds or changes a message minder (.NET MindersController.saveMinder).
 * Unlike .NET, an edit that would duplicate another minder is refused too.
 */
final readonly class SaveMessageMinder
{
    public function __construct(
        private MessageMinders $minders,
        private EnsureMinderWrites $ensureWrites,
    ) {}

    /**
     * @throws MindersReadOnlyException
     * @throws DuplicateMinderException
     */
    public function handle(Site $site, MinderDid $did, MessageMinderData $data, ?MessageMinder $existing = null): int
    {
        $this->ensureWrites->handle();

        if ($this->minders->exists($site, $did, $data, $existing?->id)) {
            throw new DuplicateMinderException('A minder for this call type and contact already exists.');
        }

        if ($existing === null) {
            return $this->minders->create($site, $did, $data);
        }

        $this->minders->update($site, $existing->id, $data);

        return $existing->id;
    }
}
