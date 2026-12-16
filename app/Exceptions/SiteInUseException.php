<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class SiteInUseException extends RuntimeException
{
    public static function withAccounts(int $count): self
    {
        return new self("{$count} client or site admin " . ($count === 1 ? 'account still uses' : 'accounts still use')
            . ' this site. Move or delete them first.');
    }
}
