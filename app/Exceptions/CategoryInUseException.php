<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class CategoryInUseException extends RuntimeException
{
    public static function withManuals(int $count): self
    {
        return new self("This category still has {$count} " . ($count === 1 ? 'manual' : 'manuals') . '. Move or delete them first.');
    }
}
