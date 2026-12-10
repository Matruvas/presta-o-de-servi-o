<?php

declare(strict_types=1);

function publicProfessionalPhoto(?string $path): ?string
{
    if ($path === null || trim($path) === '') {
        return null;
    }

    $path = str_replace('\\', '/', trim($path));
    $allowedPrefixes = ['uploads/profissionais/', '/uploads/profissionais/', 'assets/'];

    foreach ($allowedPrefixes as $prefix) {
        if (str_starts_with($path, $prefix)) {
            return '/' . ltrim($path, '/');
        }
    }

    return null;
}

function publicWhatsAppUrl(?string $phone, string $professionalName, string $appName): ?string
{
    if ($phone === null) {
        return null;
    }

    $digits = preg_replace('/\D+/', '', $phone);
    if (!is_string($digits) || !preg_match('/^55\d{10,11}$/', $digits)) {
        return null;
    }

    $message = 'Olá! Vi seu perfil no ' . $appName
        . ' e gostaria de solicitar um orçamento para ' . $professionalName . '.';

    return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
}

function normalizePublicText(string $value, int $limit = 300): string
{
    $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');

    if (mb_strlen($value, 'UTF-8') <= $limit) {
        return $value;
    }

    return rtrim(mb_substr($value, 0, $limit - 1, 'UTF-8')) . '…';
}
