<?php
/**
 * Error handling foundation.
 *
 * In debug mode problems are shown on screen. In production they are logged to
 * storage/logs/app.log and the visitor only sees a neutral error page.
 */

declare(strict_types=1);

function th_log(string $message, string $level = 'error'): void
{
    $dir = TH_ROOT . '/storage/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }

    $htaccess = $dir . '/.htaccess';
    if (is_dir($dir) && !is_file($htaccess)) {
        @file_put_contents($htaccess, "Options -Indexes\n<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n");
    }

    $safeMessage = str_replace(["\r", "\n", "\0"], ' ', $message);
    $line = sprintf("[%s] %s: %s\n", date('Y-m-d H:i:s'), strtoupper($level), $safeMessage);
    @file_put_contents($dir . '/app.log', $line, FILE_APPEND | LOCK_EX);
}

function th_render_fatal(string $detail, bool $debug): void
{
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }

    echo '<!doctype html><meta charset="utf-8"><title>Server error</title>';
    echo '<div style="font:16px/1.6 system-ui,sans-serif;max-width:40rem;margin:15vh auto;padding:0 1.5rem">';
    echo '<h1 style="font-size:1.5rem">Something went wrong</h1>';
    echo '<p>We could not complete your request. Please try again in a moment.</p>';
    if ($debug) {
        echo '<pre style="white-space:pre-wrap;background:#f6f6f6;padding:1rem;border-radius:.5rem;font-size:.85rem">'
            . htmlspecialchars($detail, ENT_QUOTES, 'UTF-8') . '</pre>';
    }
    echo '</div>';
}

function th_register_error_handling(bool $debug): void
{
    error_reporting(E_ALL);
    ini_set('display_errors', $debug ? '1' : '0');
    ini_set('log_errors', '1');

    set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
        // Convert PHP notices/warnings into exceptions so nothing passes silently.
        throw new ErrorException($message, 0, $severity, $file, $line);
    });

    set_exception_handler(static function (Throwable $e) use ($debug): void {
        th_log($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        th_render_fatal((string) $e, $debug);
    });

    register_shutdown_function(static function () use ($debug): void {
        $error = error_get_last();
        if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            th_log($error['message'] . ' in ' . $error['file'] . ':' . $error['line']);
            th_render_fatal($error['message'], $debug);
        }
    });
}
