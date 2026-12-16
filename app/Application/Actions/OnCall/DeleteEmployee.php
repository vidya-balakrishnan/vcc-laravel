<?php

declare(strict_types=1);

namespace App\Application\Actions\OnCall;

use App\Application\Contracts\OnCallDirectory;
use App\Application\DTOs\Minders\MinderDid;
use App\Application\DTOs\OnCall\Employee;
use App\Domain\OnCall\EditLog;
use App\Exceptions\OnCallReadOnlyException;
use App\Models\Site;
use App\Models\User;

/**
 * Marks an employee deleted and records it in the account's history (.NET deleteEmployee).
 */
final readonly class DeleteEmployee
{
    public function __construct(
        private OnCallDirectory $directory,
        private EnsureOnCallWrites $ensureWrites,
    ) {}

    /**
     * @throws OnCallReadOnlyException
     */
    public function handle(Site $site, MinderDid $did, Employee $employee, User $user): void
    {
        $this->ensureWrites->handle();

        $this->directory->transaction($site, function () use ($site, $did, $employee, $user): void {
            $this->directory->deleteEmployee($site, $employee->id);
            $this->directory->logEmployeeChange(
                $site,
                $did,
                $employee->id,
                'delete',
                EditLog::description(ChangedBy::header($user) . htmlspecialchars("Employee '{$employee->name}' deleted", ENT_QUOTES)),
                ChangedBy::label($user),
            );
        });
    }
}
