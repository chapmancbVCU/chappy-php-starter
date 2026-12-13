<?php
use Core\Lib\Utilities\Env;

/**
 * Read-only database inspector for the admin dashboard.
 */
return [
    // Master switch. Off by default.
    'enabled' => Env::get('DB_INSPECTOR_ENABLED') ?? 'false',

    // Even when enabled, refuses to run when APP_ENV=production unless this
    // is also true. Two flags so production access is a deliberate choice.
    'allow_in_production' => Env::get('DB_INSPECTOR_ALLOW_IN_PRODUCTION') ?? 'false',

    // Optional: name of a connection in config/database.php that uses a
    // SELECT-only DB user. Null = reuse the app's main connection (no
    // read-only session or statement timeout is applied in that case).
    'connection' => Env::get('DB_INSPECTOR_CONNECTION') ?? null,

    // Statement timeout for the dedicated connection, in milliseconds.
    'timeout_ms' => 2000,

    'page_size' => 25,
    'max_page_size' => 100,

    // Large text/blob/json values are cut to this many characters.
    'truncate_at' => 200,

    // Tables that never appear (fnmatch patterns).
    'excluded_tables' => [
        'sessions',
        'user_sessions',
        'password_resets',
        '*_tokens',
    ],

    // Column names masked in every table (fnmatch, case-insensitive).
    // Model `hidden` / `visible` constants are applied on top of these.
    'masked_columns' => [
        'password',
        '*password*',
        '*token*',
        '*secret*',
        'api_key',
        '*_key',
        'remember_*',
    ],

    // Extra per-table masks, e.g. 'users' => ['confirm'].
    'masked_by_table' => [
        // 'users' => ['confirm'],
    ],

    // Where to look for models when mapping tables to classes.
    // Earlier entries win, so app models override core ones.
    'model_paths' => [
        'App\\Models'  => ROOT . DS . 'app' . DS . 'Models',
        'Core\\Models' => CHAPPY_BASE_PATH . DS . 'vendor' . DS . 'chappy-php' . DS . 'chappy-php-framework' . DS . 'src' . DS . 'core' . DS . 'Models',
    ],
];
