<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Minder changes are switched off on this server (MINDERS_WRITE_ENABLED=false).
 */
final class MindersReadOnlyException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Minders are read-only on this server, so nothing was changed. Set MINDERS_WRITE_ENABLED=true to allow changes.');
    }
}
