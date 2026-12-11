<?php

declare(strict_types=1);

function csrfToken(): string
{
    if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf_token'];
}

function verifyCsrfToken(mixed $submittedToken): bool
{
    return is_string($submittedToken)
        && isset($_SESSION['_csrf_token'])
        && is_string($_SESSION['_csrf_token'])
        && hash_equals($_SESSION['_csrf_token'], $submittedToken);
}

function setFlashMessage(string $type, string $message): void
{
    $_SESSION['_flash'] = [
        'type' => $type === 'success' ? 'success' : 'error',
        'message' => $message,
    ];
}

function consumeFlashMessage(): ?array
{
    $message = $_SESSION['_flash'] ?? null;
    unset($_SESSION['_flash']);

    return is_array($message) ? $message : null;
}

function redirectTo(string $path): never
{
    header('Location: ' . appUrl($path), true, 303);
    exit;
}

function clientIpHash(): string
{
    $address = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $applicationKey = (string) envValue('APP_KEY', '');

    if (strlen($applicationKey) < 32) {
        throw new RuntimeException('APP_KEY precisa conter ao menos 32 caracteres.');
    }

    return hash_hmac('sha256', $address, $applicationKey);
}
