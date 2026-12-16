<?php

declare(strict_types=1);

return [

    // Product name shown in the UI (Web.config appSettings "title").
    'name' => env('VCC_PORTAL_NAME', 'VCC Portal'),

    // The legacy .NET portal, for modules that have not been migrated yet.
    'legacy_url' => rtrim((string) env('VCC_LEGACY_URL', ''), '/'),

    // Password reset still lives in the legacy portal (Web.config resetURL / ForgotPass).
    'forgot_password_url' => env('VCC_FORGOT_PASSWORD_URL', ''),

];
