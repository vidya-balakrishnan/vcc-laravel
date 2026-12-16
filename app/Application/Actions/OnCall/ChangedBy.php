<?php

declare(strict_types=1);

namespace App\Application\Actions\OnCall;

use App\Domain\Users\UserType;
use App\Models\User;

/**
 * How portal changes are credited in OpenAnswer's history (.NET saveEmployee / deleteEmployee).
 */
final class ChangedBy
{
    public function handle(User $user): string
    {
        return self::label($user);
    }

    /**
     * ccact_accounts_edits.user_username.
     */
    public static function label(User $user): string
    {
        return match ($user->type) {
            UserType::SystemAdmin => 'VCC Portal - System Admin',
            UserType::SiteAdmin => 'VCC Portal - Site Admin',
            default => 'VCC Portal - Client',
        };
    }

    /**
     * The start of the history text, naming the portal user.
     */
    public static function header(User $user): string
    {
        return '<br>Changed by: ' . htmlspecialchars((string) $user->username, ENT_QUOTES) . '<br>';
    }
}
