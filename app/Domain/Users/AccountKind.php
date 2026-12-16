<?php

declare(strict_types=1);

namespace App\Domain\Users;

/**
 * Which admin module manages an account. Derived from the legacy `type` and `multiSite` columns.
 */
enum AccountKind: string
{
    case SystemAdmin = 'system-admin';
    case SiteAdmin = 'site-admin';
    case MultisiteClient = 'multisite-client';
    case Client = 'client';

    public static function of(?UserType $type, ?bool $multiSite): ?self
    {
        return match ($type) {
            UserType::SystemAdmin => self::SystemAdmin,
            UserType::SiteAdmin => self::SiteAdmin,
            UserType::Client => $multiSite === true ? self::MultisiteClient : self::Client,
            null => null,
        };
    }
}
