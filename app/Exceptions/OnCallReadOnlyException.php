<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * On-call changes are switched off on this server (ONCALL_WRITE_ENABLED=false).
 */
final class OnCallReadOnlyException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('On-call lists are read-only on this server, so nothing was changed. Set ONCALL_WRITE_ENABLED=true to allow changes.');
    }
}
