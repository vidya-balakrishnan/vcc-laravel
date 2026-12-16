<?php

declare(strict_types=1);

namespace App\Domain\Users;

/**
 * `users.type` in the legacy schema (column comment: 1=Client, 2=Site Admin, 3=System Admin).
 */
enum UserType: int
{
    case Client = 1;
    case SiteAdmin = 2;
    case SystemAdmin = 3;

    public function label(): string
    {
        return match ($this) {
            self::Client => 'Client',
            self::SiteAdmin => 'Site Admin',
            self::SystemAdmin => 'System Admin',
        };
    }
}
