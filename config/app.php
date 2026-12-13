<?php
declare(strict_types=1);

use Dotenv\Dotenv;

$rootPath = dirname(__DIR__);

if (file_exists($rootPath . '/.env')) {
    $dotenv = Dotenv::createImmutable($rootPath);
    $dotenv->safeLoad();
}

$env = static function (string $key, mixed $default = null): mixed {
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    if ($value === false || $value === null || $value === '') {
        return $default;
    }
    return $value;
};

$appEnv = strtolower((string) $env('APP_ENV', 'production'));
$appDebug = filter_var($env('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN);

// Enforce production safety: never allow debug exposure in production
if ($appEnv === 'production') {
    $appDebug = false;
}

$appUrl = rtrim((string) $env('APP_URL', 'https://portal.skvhouston.org'), '/');
$parsedUrl = parse_url($appUrl);
$basePath = isset($parsedUrl['path']) ? rtrim($parsedUrl['path'], '/') : '';

$config = [
    'app' => [
        'name' => (string) $env('APP_NAME', 'SKV Houston Devotee Portal'),
        'env' => $appEnv,
        'debug' => $appDebug,
        'url' => $appUrl,
        'base_path' => $basePath,
        'timezone' => (string) $env('APP_TIMEZONE', 'America/Chicago'),
        'root_path' => $rootPath,
    ],
    'db' => [
        'host' => (string) $env('DB_HOST', 'localhost'),
        'port' => (int) $env('DB_PORT', 3306),
        'database' => (string) $env('DB_DATABASE', ''),
        'username' => (string) $env('DB_USERNAME', ''),
        'password' => (string) $env('DB_PASSWORD', ''),
        'charset' => 'utf8mb4',
    ],
    'google' => [
        'client_id' => (string) $env('GOOGLE_CLIENT_ID', ''),
        'client_secret' => (string) $env('GOOGLE_CLIENT_SECRET', ''),
        'redirect_uri' => (string) $env('GOOGLE_REDIRECT_URI', $appUrl . '/auth/google/callback'),
    ],
    'mail' => [
        'host' => (string) $env('SMTP_HOST', ''),
        'port' => (int) $env('SMTP_PORT', 587),
        'username' => (string) $env('SMTP_USERNAME', ''),
        'password' => (string) $env('SMTP_PASSWORD', ''),
        'encryption' => strtolower((string) $env('SMTP_ENCRYPTION', 'tls')),
        'from_address' => (string) $env('MAIL_FROM_ADDRESS', ''),
        'from_name' => (string) $env('MAIL_FROM_NAME', 'SKV Houston Temple'),
    ],
    'portal' => [
        'events_iframe_url' => (string) $env('EVENTS_IFRAME_URL', 'https://skvhouston.org/events-list/'),
        'events_iframe_height' => max(280, min(1400, (int) $env('EVENTS_IFRAME_HEIGHT', 500))),
        'temple_website_url' => (string) $env('TEMPLE_WEBSITE_URL', 'https://skvhouston.org/'),
        'password_reset_expiry_minutes' => max(5, min(120, (int) $env('PASSWORD_RESET_EXPIRY_MINUTES', 30))),
        'session_timeout_minutes' => max(10, min(1440, (int) $env('SESSION_TIMEOUT_MINUTES', 60))),
        'remember_me_days' => max(1, min(90, (int) $env('REMEMBER_ME_DAYS', 30))),
    ],
];

// Validate critical startup configuration
if (filter_var($config['app']['url'], FILTER_VALIDATE_URL) === false) {
    throw new RuntimeException('Invalid APP_URL configuration.');
}
if (filter_var($config['portal']['events_iframe_url'], FILTER_VALIDATE_URL) === false) {
    throw new RuntimeException('Invalid EVENTS_IFRAME_URL configuration.');
}
if (filter_var($config['portal']['temple_website_url'], FILTER_VALIDATE_URL) === false) {
    throw new RuntimeException('Invalid TEMPLE_WEBSITE_URL configuration.');
}

// Store internal timestamps consistently in UTC
date_default_timezone_set('UTC');

return $config;
