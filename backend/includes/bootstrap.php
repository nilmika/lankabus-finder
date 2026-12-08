<?php
declare(strict_types=1);

// Loaded first on every page: config, DB, session, security headers
$GLOBALS['cfg'] = require __DIR__ . '/../config/config.php';
$local = __DIR__ . '/../config/config.local.php';
if (is_file($local)) {
    $GLOBALS['cfg'] = array_replace_recursive($GLOBALS['cfg'], require $local);
}

function cfg(string $key)
{
    return $GLOBALS['cfg'][$key] ?? null;
}

date_default_timezone_set(cfg('timezone'));

$GLOBALS['debug'] = cfg('debug') ?? in_array($_SERVER['SERVER_NAME'] ?? 'cli', ['localhost', '127.0.0.1', '::1', 'cli'], true);
ini_set('display_errors', $GLOBALS['debug'] ? '1' : '0');
ini_set('log_errors', '1');
if (!$GLOBALS['debug'] && PHP_SAPI !== 'cli') {
    set_exception_handler(function (Throwable $ex): void {
        error_log('LankaBus: ' . $ex);
        http_response_code(500);
        if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
            header('Content-Type: application/json');
            exit('{"error":"Server error. Please try again later."}');
        }
        exit('<!doctype html><meta charset="utf-8"><title>Error</title><h1>Something went wrong</h1><p>Please try again in a moment.</p>');
    });
}

require __DIR__ . '/../config/db.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/queries.php';
require __DIR__ . '/search.php';
require __DIR__ . '/route_ops.php';
require __DIR__ . '/suggestions.php';

if (PHP_SAPI !== 'cli') {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_set_cookie_params([
            'lifetime' => 0, 'path' => '/', 'secure' => $https,
            'httponly' => true, 'samesite' => 'Lax',
        ]);
        session_start();
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}
