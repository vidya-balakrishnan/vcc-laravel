<?php

declare(strict_types=1);

namespace App\Domain\Users;

/**
 * Permission flags a System Admin can hold. Each case is the legacy `users` column name.
 */
enum SystemPermission: string
{
    case ManageSiteAdmins = 'siteAdmins';
    case EditSites = 'sites';
    case ManageSystemAdmins = 'systemAdmins';
    case ManageManuals = 'manuals';

    public function label(): string
    {
        return match ($this) {
            self::ManageSiteAdmins => 'Site Admins',
            self::EditSites => 'Edit Sites',
            self::ManageSystemAdmins => 'System Admins',
            self::ManageManuals => 'Manage Manuals',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::ManageSiteAdmins => 'Create and manage site administrator accounts.',
            self::EditSites => 'Add, edit and remove call-center sites.',
            self::ManageSystemAdmins => 'Create and manage System Admin accounts (this module).',
            self::ManageManuals => 'Upload and organise manuals and categories.',
        };
    }
}
