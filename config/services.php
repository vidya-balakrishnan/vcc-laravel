<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Active Directory used by LDAP-flagged accounts (Web.config DirectoryPath / DirectoryDomain).
    'ldap' => [
        'host' => env('LDAP_HOST', ''),
        'domain' => env('LDAP_DOMAIN', ''),
        'timeout' => (int) env('LDAP_TIMEOUT', 5),
    ],

    // Pentaho reporting user sync (Web.config apiURL / pentahoAuth). Off unless explicitly enabled.
    'pentaho' => [
        'enabled' => (bool) env('PENTAHO_SYNC_ENABLED', false),
        'url' => env('PENTAHO_URL', ''),
        'auth' => env('PENTAHO_AUTH', ''),
        'timeout' => (int) env('PENTAHO_TIMEOUT', 10),
        // Where users read reports (Web.config reportURL), e.g. https://reporting.answernet.com:8080/
        'reports_url' => env('PENTAHO_REPORTS_URL', ''),
    ],

];
