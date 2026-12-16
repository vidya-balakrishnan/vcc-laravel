<?php

declare(strict_types=1);

namespace App\Application\Actions\OnCall;

use App\Application\Contracts\OnCallDirectory;
use App\Application\DTOs\OnCall\CallList;
use App\Exceptions\OnCallReadOnlyException;
use App\Models\Site;

/**
 * Marks an on-call list deleted (.NET deleteList).
 */
final readonly class DeleteCallList
{
    public function __construct(
        private OnCallDirectory $directory,
        private EnsureOnCallWrites $ensureWrites,
    ) {}

    /**
     * @throws OnCallReadOnlyException
     */
    public function handle(Site $site, CallList $list): void
    {
        $this->ensureWrites->handle();
        $this->directory->deleteCallList($site, $list->id);
    }
}
