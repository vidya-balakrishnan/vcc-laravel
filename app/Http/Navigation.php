<?php

declare(strict_types=1);

namespace App\Http;

use App\Application\Actions\OnCall\ResolveOnCallScope;
use App\Domain\Users\AccountKind;
use App\Domain\Users\ClientPermission;
use App\Models\Manual;
use App\Models\Site;
use App\Models\User;

/**
 * The portal's modules as the sidebar and the dashboard show them, in one place so both
 * stay in the same order. Only the modules the user may open are returned.
 *
 * @phpstan-type Item array{label: string, icon: string, route: string, active: string|list<string>, description: string}
 */
final class Navigation
{
    /** Pages that are not about one site, where the header has no site selector. */
    public const array SITELESS_ROUTES = ['admin.*', 'password.*'];

    /**
     * Site modules (the .NET site menu).
     *
     * @return list<Item>
     */
    public static function main(User $user): array
    {
        $openAnswer = $user->homeSite?->hasOpenAnswer() === true;

        return self::visible([
            [$user->canViewCalls(), 'Calls', 'phone', 'calls.index', 'calls.*', 'Search the call log, read messages and play recordings.'],
            [$openAnswer && ResolveOnCallScope::allows($user), 'On-Call', 'clock', 'on-call.index', 'on-call.*', 'Employees, contacts and on-call lists for each DID.'],
            [$openAnswer && $user->isAdmin(), 'Minders', 'bell', 'minders.index', 'minders.*', 'Remind people about waiting messages and send scheduled announcements.'],
            [$user->isAdmin() || $user->hasClientPermission(ClientPermission::Reports), 'Reports', 'chart', 'reports.index', 'reports.*', 'Open the Pentaho reports.'],
            [$user->can('viewAny', [User::class, AccountKind::Client]), 'Client Users', 'users', 'client-users.index', 'client-users.*', 'Client logins for the accounts at your site.'],
            [true, 'Tools', 'wrench', 'tools.index', 'tools.*', 'Manuals, training videos and VCQ monitors.'],
        ]);
    }

    /**
     * System administration (the .NET System Admin area).
     *
     * @return list<Item>
     */
    public static function administration(User $user): array
    {
        return self::visible([
            [$user->can('viewAny', [User::class, AccountKind::SystemAdmin]), 'System Users', 'shield', 'admin.system-users.index', 'admin.system-users.*', 'Add, edit and remove System Admin accounts and their permissions.'],
            [$user->can('viewAny', [User::class, AccountKind::SiteAdmin]), 'Site Admins', 'users', 'admin.site-admins.index', 'admin.site-admins.*', 'Manage the administrators of each call-center site.'],
            [$user->can('viewAny', Site::class), 'Sites', 'building', 'admin.sites.index', 'admin.sites.*', 'Call-center sites and their database connections.'],
            [$user->can('viewAny', Manual::class), 'Manuals', 'book', 'admin.manuals.index', ['admin.manuals.*', 'admin.manual-categories.*'], 'Upload and organise the PDF guides shown in the portal.'],
            [$user->can('viewAny', [User::class, AccountKind::MultisiteClient]), 'Multisite Clients', 'id', 'admin.multisite-clients.index', 'admin.multisite-clients.*', 'Client logins that see accounts across several sites.'],
        ]);
    }

    /**
     * @param  list<array{0: bool, 1: string, 2: string, 3: string, 4: string|list<string>, 5: string}>  $items
     *
     * @return list<Item>
     */
    private static function visible(array $items): array
    {
        $visible = [];

        foreach ($items as [$allowed, $label, $icon, $route, $active, $description]) {
            if ($allowed) {
                $visible[] = ['label' => $label, 'icon' => $icon, 'route' => $route, 'active' => $active, 'description' => $description];
            }
        }

        return $visible;
    }
}
