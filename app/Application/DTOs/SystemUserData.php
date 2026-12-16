<?php

declare(strict_types=1);

namespace App\Application\DTOs;

use App\Domain\Users\SystemPermission;

/**
 * Validated input for creating or updating a System Admin account.
 */
final readonly class SystemUserData
{
    /**
     * @param  list<SystemPermission>  $permissions
     */
    public function __construct(
        public string $firstName,
        public string $lastName,
        public string $email,
        public bool $usesDirectory,
        #[\SensitiveParameter]
        public ?string $password,
        public array $permissions,
        public ?string $username = null,
    ) {}

    /**
     * Every permission column with its granted state, ready to persist.
     *
     * @return array<string, bool>
     */
    public function permissionColumns(): array
    {
        $columns = [];

        foreach (SystemPermission::cases() as $permission) {
            $columns[$permission->value] = in_array($permission, $this->permissions, true);
        }

        return $columns;
    }
}
