<?php

declare(strict_types=1);

return [

    // Product name shown in the UI (Web.config appSettings "title").
    'name' => env('VCC_PORTAL_NAME', 'VCC Portal'),

    // The legacy .NET portal, for modules that have not been migrated yet.
    'legacy_url' => rtrim((string) env('VCC_LEGACY_URL', ''), '/'),

    // Password reset still lives in the legacy portal (Web.config resetURL / ForgotPass).
    'forgot_password_url' => env('VCC_FORGOT_PASSWORD_URL', ''),

    // Usernames that get a reduced menu: no Reports (unless a client with the Reports permission),
    // no Client Users and no Tools. Comma-separated; the .NET portal hard-coded "jetspring".
    'restricted_menu_usernames' => array_values(array_filter(array_map(
        static fn(string $name): string => strtolower(trim($name)),
        explode(',', (string) env('VCC_RESTRICTED_MENU_USERNAMES', 'jetspring')),
    ))),

    'minders' => [
        // Minders change live vcc_minders data; keep this off (read-only) except in production or a deliberate test.
        'write_enabled' => (bool) env('MINDERS_WRITE_ENABLED', false),

        // Database on each site's OpenAnswer server that holds message_minders.
        'message_database' => env('MINDERS_MESSAGE_DATABASE', 'vcc_minders'),
    ],

    'on_call' => [
        // On-call pages change live OpenAnswer employees, contacts and lists; keep this off (read-only) except in production or a deliberate test.
        'write_enabled' => (bool) env('ONCALL_WRITE_ENABLED', false),
    ],

    'calls' => [
        // With no search or date range, the call log shows this many days (as the .NET procedures did).
        'recent_days' => (int) env('VCC_CALLS_RECENT_DAYS', 30),

        // OpenAnswer account whose calls are stored in Central time but shown in Eastern (.NET EasternAccountId).
        'eastern_account_id' => (int) env('VCC_CALLS_EASTERN_ACCOUNT_ID', 775),

        // Seconds to wait for the XCally server when streaming a recording.
        'recording_timeout' => (int) env('VCC_RECORDING_TIMEOUT', 60),
    ],

];
