<?php

declare(strict_types=1);

function loadEnvironmentFile(string $filePath): void
{
    if (!is_readable($filePath)) {
        return;
    }

    $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $line = trim($line);

        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);

        if ($key === '' || getenv($key) !== false) {
            continue;
        }

        if (
            strlen($value) >= 2
            && (($value[0] === '"' && $value[strlen($value) - 1] === '"')
                || ($value[0] === "'" && $value[strlen($value) - 1] === "'"))
        ) {
            $value = substr($value, 1, -1);
        }

        putenv($key . '=' . $value);
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }
}

loadEnvironmentFile(dirname(__DIR__, 2) . '/.env');

function envValue(string $key, mixed $default = null): mixed
{
    $value = getenv($key);

    if ($value === false) {
        $value = $_ENV[$key] ?? null;
    }

    if ($value === null || $value === '') {
        return $default;
    }

    $normalized = strtolower(trim((string) $value));

    return match ($normalized) {
        'true', '(true)' => true,
        'false', '(false)' => false,
        'null', '(null)' => null,
        default => $value,
    };
}

const APP_NAME = 'Prestadores Locais';
const APP_ENV = 'production';

return [
    'name' => envValue('APP_NAME', APP_NAME),
    'env' => envValue('APP_ENV', APP_ENV),
    'timezone' => envValue('APP_TIMEZONE', 'America/Sao_Paulo'),
    'base_url' => rtrim((string) envValue('APP_BASE_URL', ''), '/'),
    'debug' => (bool) envValue('APP_DEBUG', false),
    'session_idle_timeout' => max(300, (int) envValue('SESSION_IDLE_TIMEOUT', 1800)),
    'session_absolute_timeout' => max(1800, (int) envValue('SESSION_ABSOLUTE_TIMEOUT', 43200)),
];
