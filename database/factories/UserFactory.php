<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Users\SystemPermission;
use App\Domain\Users\UserType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'username' => fake()->unique()->userName(),
            'password' => static::$password ??= Hash::make('password'),
            'fname' => fake()->firstName(),
            'lname' => fake()->lastName(),
            'email' => fake()->safeEmail(),
            'type' => UserType::Client,
            'account' => '0',
            'site' => null,
            'multiSite' => false,
            'LDAP' => false,
            'siteAdmins' => false,
            'sites' => false,
            'systemAdmins' => false,
            'manuals' => false,
            'callLogs' => false,
            'segmentLog' => false,
            'recordings' => false,
            'reports' => false,
            'onCall' => false,
            'agents' => false,
            'dispatch' => false,
        ];
    }

    public function systemAdmin(): static
    {
        return $this->state(['type' => UserType::SystemAdmin, 'account' => '0']);
    }

    public function siteAdmin(): static
    {
        return $this->state(['type' => UserType::SiteAdmin]);
    }

    /**
     * A System Admin allowed to manage other System Admins.
     */
    public function systemUserManager(): static
    {
        return $this->systemAdmin()->withPermissions(SystemPermission::ManageSystemAdmins);
    }

    public function withPermissions(SystemPermission ...$permissions): static
    {
        return $this->state(array_fill_keys(
            array_map(static fn(SystemPermission $p): string => $p->value, $permissions),
            true,
        ));
    }

    public function ldap(): static
    {
        return $this->state(['LDAP' => true]);
    }
}
