<?php

declare(strict_types=1);

$appConfig = require __DIR__ . '/config/app.php';

date_default_timezone_set($appConfig['timezone']);

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), camera=(), microphone=()');
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');

    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        ini_set('session.cookie_secure', '1');
    }

    session_name('prestadores_session');
    session_start();
}

error_reporting($appConfig['debug'] ? E_ALL : 0);

set_exception_handler(static function (Throwable $exception) use ($appConfig): void {
    $message = $appConfig['debug']
        ? $exception->getMessage()
        : 'Ocorreu um erro interno. Tente novamente.';

    error_log(sprintf(
        '[%s] %s in %s:%d',
        date('Y-m-d H:i:s'),
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine()
    ));

    http_response_code(500);

    if (PHP_SAPI !== 'cli') {
        echo htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
});
