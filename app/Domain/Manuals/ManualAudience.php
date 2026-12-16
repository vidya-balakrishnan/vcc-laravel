<?php

declare(strict_types=1);

namespace App\Domain\Manuals;

use App\Domain\Users\UserType;

/**
 * Who may open a manual (legacy manuals.type: 1=Internal, 2=Client, 3=Both, 4=SysAdmins/NCSM/Plus Ones).
 */
enum ManualAudience: int
{
    case Internal = 1;
    case Client = 2;
    case Both = 3;
    case Leadership = 4;

    public function label(): string
    {
        return match ($this) {
            self::Internal => 'Internal',
            self::Client => 'Clients',
            self::Both => 'Everyone',
            self::Leadership => 'Leadership',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Internal => 'Site Admins and System Admins.',
            self::Client => 'Client users only.',
            self::Both => 'Clients and all admins.',
            self::Leadership => 'System Admins, NCSM and Plus Ones (and internal manuals).',
        };
    }

    /**
     * The audiences an account type may open (.NET ViewDocController rules).
     *
     * @return list<self>
     */
    public static function visibleTo(?UserType $type): array
    {
        return match ($type) {
            UserType::SystemAdmin => [self::Internal, self::Both, self::Leadership],
            UserType::SiteAdmin => [self::Internal, self::Both],
            UserType::Client => [self::Client, self::Both],
            null => [],
        };
    }
}
