<?php

declare(strict_types=1);

namespace App\Application\Actions\Minders;

use App\Application\Contracts\MessageMinders;
use App\Application\DTOs\Minders\MessageMinder;
use App\Exceptions\MindersReadOnlyException;
use App\Models\Site;

/**
 * .NET MindersController.deleteMinder.
 */
final readonly class DeleteMessageMinder
{
    public function __construct(
        private MessageMinders $minders,
        private EnsureMinderWrites $ensureWrites,
    ) {}

    /**
     * @throws MindersReadOnlyException
     */
    public function handle(Site $site, MessageMinder $minder): void
    {
        $this->ensureWrites->handle();

        $this->minders->delete($site, $minder->id);
    }
}
