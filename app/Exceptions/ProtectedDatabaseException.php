<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class ProtectedDatabaseException extends RuntimeException
{
    public static function forCommand(string $command): self
    {
        return new self(
            "Refusing to run [{$command}]: the database is protected (DB_PROTECTED=true). "
            . 'Schema and data changes to the shared VCC database require explicit approval '
            . 'and must be applied manually by a DBA.',
        );
    }
}
