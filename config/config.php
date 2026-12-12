<?php
/**
 * Toyaab Handle - configuration loader.
 *
 * Reads settings from the environment (a .env file in the project root, or real
 * server environment variables set through cPanel). No secret is ever hardcoded.
 */

declare(strict_types=1);

/** Very small .env reader: KEY=VALUE per line, # starts a comment. */
function th_load_env(string $file): void
{
    if (!is_readable($file)) {
        return;
    }

    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);

        // Strip inline comments and surrounding quotes.
        if (!str_starts_with($value, '"') && !str_starts_with($value, "'") && str_contains($value, ' #')) {
            $value = trim(substr($value, 0, strpos($value, ' #')));
        }
        $value = trim($value, "\"'");

        if (getenv($key) === false) {
            putenv("$key=$value");
        }
    }
}

/** Read a config value from the environment with a fallback. */
function th_env(string $key, mixed $default = null): mixed
{
    $value = getenv($key);
    if ($value === false || $value === '') {
        return $default;
    }

    return match (strtolower($value)) {
        'true'  => true,
        'false' => false,
        'null'  => null,
        default => $value,
    };
}

th_load_env(TH_ROOT . '/.env');

return [
    'app' => [
        'name'       => (string) th_env('APP_NAME', 'Toyaab Handle'),
        'env'        => (string) th_env('APP_ENV', 'production'),
        'debug'      => (bool) th_env('APP_DEBUG', false),
        'url'        => rtrim((string) th_env('APP_URL', 'http://localhost:8000'), '/'),
        'handle_url' => rtrim((string) th_env('APP_BASE_HANDLE_URL', 'https://handle.toyaab.com'), '/'),
    ],
    'db' => [
        'host'    => (string) th_env('DB_HOST', '127.0.0.1'),
        'port'    => (int) th_env('DB_PORT', 3306),
        'name'    => (string) th_env('DB_NAME', 'toyaab_handle'),
        'user'    => (string) th_env('DB_USER', 'root'),
        'pass'    => (string) th_env('DB_PASS', ''),
        'charset' => (string) th_env('DB_CHARSET', 'utf8mb4'),
    ],
    'paths' => [
        'storage' => TH_ROOT . '/storage',
        'uploads' => TH_ROOT . '/storage/uploads',
        'logs'    => TH_ROOT . '/storage/logs',
        'views'   => TH_ROOT . '/views',
    ],
    'session' => [
        'name'     => 'toyaab_handle_session',
        'lifetime' => 60 * 60 * 8, // 8 hours
    ],
    'auth' => [
        // Accounts stay "pending" until the emailed link is opened.
        'require_email_verification' => (bool) th_env('AUTH_REQUIRE_EMAIL_VERIFICATION', true),
        'verification_ttl_minutes'   => (int) th_env('AUTH_VERIFICATION_TTL_MINUTES', 1440), // 24h
        'reset_ttl_minutes'          => (int) th_env('AUTH_RESET_TTL_MINUTES', 60),
        'max_login_attempts'         => (int) th_env('AUTH_MAX_LOGIN_ATTEMPTS', 5),
        'lockout_minutes'            => (int) th_env('AUTH_LOCKOUT_MINUTES', 15),
        'remember_days'              => (int) th_env('AUTH_REMEMBER_DAYS', 30),
        'remember_cookie'            => (string) th_env('AUTH_REMEMBER_COOKIE', 'th_remember'),
    ],
    'mail' => [
        'driver'       => (string) th_env('MAIL_DRIVER', 'log'), // log | mail | smtp
        'from_address' => (string) th_env('MAIL_FROM_ADDRESS', 'no-reply@toyaab.com'),
        'from_name'    => (string) th_env('MAIL_FROM_NAME', 'Toyaab Handle'),
        'smtp' => [
            'host'       => (string) th_env('SMTP_HOST', ''),
            'port'       => (int) th_env('SMTP_PORT', 587),
            'username'   => (string) th_env('SMTP_USERNAME', ''),
            'password'   => (string) th_env('SMTP_PASSWORD', ''),
            'encryption' => (string) th_env('SMTP_ENCRYPTION', 'tls'),
        ],
    ],
    'billing' => [
        'currency' => strtoupper((string) th_env('BILLING_CURRENCY', 'USD')),
        'gateway'  => strtolower((string) th_env('BILLING_GATEWAY', 'none')), // none | paystack | flutterwave | stripe
        'paystack' => [
            'secret_key'     => (string) th_env('PAYSTACK_SECRET_KEY', ''),
            'public_key'     => (string) th_env('PAYSTACK_PUBLIC_KEY', ''),
            'webhook_secret' => (string) th_env('PAYSTACK_WEBHOOK_SECRET', ''),
        ],
        'flutterwave' => [
            'secret_key'   => (string) th_env('FLUTTERWAVE_SECRET_KEY', ''),
            'public_key'   => (string) th_env('FLUTTERWAVE_PUBLIC_KEY', ''),
            'webhook_hash' => (string) th_env('FLUTTERWAVE_WEBHOOK_HASH', ''),
        ],
        'stripe' => [
            'secret_key'      => (string) th_env('STRIPE_SECRET_KEY', ''),
            'publishable_key' => (string) th_env('STRIPE_PUBLISHABLE_KEY', ''),
            'webhook_secret'  => (string) th_env('STRIPE_WEBHOOK_SECRET', ''),
        ],
    ],
];
