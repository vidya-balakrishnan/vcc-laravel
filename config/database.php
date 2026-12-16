<?php

declare(strict_types=1);

use Illuminate\Support\Str;
use Pdo\Mysql;

/*
| Connection template for the legacy MySQL/MariaDB databases the .NET portal
| uses (Web.config connectionStrings). Each one reads <PREFIX>_HOST, _PORT,
| _DATABASE, _USERNAME and _PASSWORD from the environment and hardcodes nothing.
*/
$legacyMysql = static fn(string $prefix, string $charset = 'utf8mb4', string $collation = 'utf8mb4_unicode_ci'): array => [
    'driver' => 'mysql',
    'url' => env("{$prefix}_URL"),
    'host' => env("{$prefix}_HOST", ''),
    'port' => env("{$prefix}_PORT", '3306'),
    'database' => env("{$prefix}_DATABASE", ''),
    'username' => env("{$prefix}_USERNAME", ''),
    'password' => env("{$prefix}_PASSWORD", ''),
    'unix_socket' => '',
    'charset' => env("{$prefix}_CHARSET", $charset),
    'collation' => env("{$prefix}_COLLATION", $collation),
    'prefix' => '',
    'prefix_indexes' => true,
    'strict' => true,
    'engine' => null,
    'options' => extension_loaded('pdo_mysql') ? array_filter([
        Mysql::ATTR_SSL_CA => env("{$prefix}_SSL_CA"),
        // Seconds to wait for the server to answer a connection; an unreachable
        // server must fail well within PHP's 30-second request limit.
        PDO::ATTR_TIMEOUT => (int) env("{$prefix}_TIMEOUT", 5),
    ]) : [],
];

return [

    /*
    |--------------------------------------------------------------------------
    | Default Database Connection Name
    |--------------------------------------------------------------------------
    |
    | Here you may specify which of the database connections below you wish
    | to use as your default connection for database operations. This is
    | the connection which will be utilized unless another connection
    | is explicitly specified when you execute a query / statement.
    |
    */

    'default' => env('DB_CONNECTION', 'sqlite'),

    /*
    |--------------------------------------------------------------------------
    | Protected Database
    |--------------------------------------------------------------------------
    |
    | The VCC database is shared with the live .NET portal and is the source of
    | truth. While protected, Artisan refuses every command that can create,
    | alter, seed or wipe schema or data (migrate, db:seed, db:wipe, ...).
    | Only disable this for a disposable local or test database.
    |
    */

    'protected' => (bool) env('DB_PROTECTED', true),

    /*
    |--------------------------------------------------------------------------
    | Database Connections
    |--------------------------------------------------------------------------
    |
    | Below are all of the database connections defined for your application.
    | An example configuration is provided for each database system which
    | is supported by Laravel. You're free to add / remove connections.
    |
    */

    'connections' => [

        'sqlite' => [
            'driver' => 'sqlite',
            'url' => env('DB_URL'),
            'database' => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix' => '',
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
            'busy_timeout' => null,
            'journal_mode' => null,
            'synchronous' => null,
            'transaction_mode' => 'DEFERRED',
        ],

        'mysql' => [
            'driver' => 'mysql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => env('DB_CHARSET', 'utf8mb4'),
            'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                Mysql::ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'mariadb' => [
            'driver' => 'mariadb',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => env('DB_CHARSET', 'utf8mb4'),
            'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                Mysql::ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'pgsql' => [
            'driver' => 'pgsql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '5432'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => env('DB_SSLMODE', 'prefer'),
        ],

        'sqlsrv' => [
            'driver' => 'sqlsrv',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', 'localhost'),
            'port' => env('DB_PORT', '1433'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            // 'encrypt' => env('DB_ENCRYPT', 'yes'),
            // 'trust_server_certificate' => env('DB_TRUST_SERVER_CERTIFICATE', 'false'),
        ],

        /*
        | Databases carried over from the .NET portal's Web.config.
        | The main vcc_portal database (vcc_portalEntities, vcc_portalEntities2,
        | savccEntities) is the default connection above.
        */

        // oaEntities: OpenAnswer database (per-site overrides come from `sites`).
        // Site OpenAnswer servers run an old MySQL that rejects utf8mb4.
        'oa' => $legacyMysql('OA_DB', 'utf8', 'utf8_general_ci'),

        // xcallyEntities: XCALLY call-center database.
        'xcally' => $legacyMysql('XCALLY_DB'),

        // motionEntities: an999motion.
        'motion' => $legacyMysql('MOTION_DB'),

        // vcc_mindersEntities and systemMindersEntities (same vcc_minders database).
        'minders' => $legacyMysql('MINDERS_DB'),

        // appSettings dbServer/dbUser/dbPass/myDB: replication server for per-site databases.
        'replication' => $legacyMysql('REPLICATION_DB'),

        // CallScripterEntities: SQL Server (requires the pdo_sqlsrv extension).
        'callscripter' => [
            'driver' => 'sqlsrv',
            'url' => env('CALLSCRIPTER_DB_URL'),
            'host' => env('CALLSCRIPTER_DB_HOST', ''),
            'port' => env('CALLSCRIPTER_DB_PORT', '1433'),
            'database' => env('CALLSCRIPTER_DB_DATABASE', ''),
            'username' => env('CALLSCRIPTER_DB_USERNAME', ''),
            'password' => env('CALLSCRIPTER_DB_PASSWORD', ''),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'encrypt' => env('CALLSCRIPTER_DB_ENCRYPT', 'no'),
            'trust_server_certificate' => env('CALLSCRIPTER_DB_TRUST_SERVER_CERTIFICATE', 'false'),
            'login_timeout' => (int) env('CALLSCRIPTER_DB_TIMEOUT', 5),
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Migration Repository Table
    |--------------------------------------------------------------------------
    |
    | This table keeps track of all the migrations that have already run for
    | your application. Using this information, we can determine which of
    | the migrations on disk haven't actually been run on the database.
    |
    */

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Redis Databases
    |--------------------------------------------------------------------------
    |
    | Redis is an open source, fast, and advanced key-value store that also
    | provides a richer body of commands than a typical key-value system
    | such as Memcached. You may define your connection settings here.
    |
    */

    'redis' => [

        'client' => env('REDIS_CLIENT', 'phpredis'),

        'options' => [
            'cluster' => env('REDIS_CLUSTER', 'redis'),
            'prefix' => env('REDIS_PREFIX', Str::slug((string) env('APP_NAME', 'laravel')) . '-database-'),
            'persistent' => env('REDIS_PERSISTENT', false),
        ],

        'default' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'username' => env('REDIS_USERNAME'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_DB', '0'),
            'max_retries' => env('REDIS_MAX_RETRIES', 3),
            'backoff_algorithm' => env('REDIS_BACKOFF_ALGORITHM', 'decorrelated_jitter'),
            'backoff_base' => env('REDIS_BACKOFF_BASE', 100),
            'backoff_cap' => env('REDIS_BACKOFF_CAP', 1000),
        ],

        'cache' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'username' => env('REDIS_USERNAME'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_CACHE_DB', '1'),
            'max_retries' => env('REDIS_MAX_RETRIES', 3),
            'backoff_algorithm' => env('REDIS_BACKOFF_ALGORITHM', 'decorrelated_jitter'),
            'backoff_base' => env('REDIS_BACKOFF_BASE', 100),
            'backoff_cap' => env('REDIS_BACKOFF_CAP', 1000),
        ],

    ],

];
