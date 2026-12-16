<?php

declare(strict_types=1);

namespace App\Application\Actions\Minders;

use App\Exceptions\MindersReadOnlyException;
use App\Models\SystemMinder;

/**
 * .NET MindersController.deleteSysMinder.
 */
final readonly class DeleteSystemMinder
{
    public function __construct(private EnsureMinderWrites $ensureWrites) {}

    /**
     * @throws MindersReadOnlyException
     */
    public function handle(SystemMinder $minder): void
    {
        $this->ensureWrites->handle();

        $minder->delete();
    }
}
