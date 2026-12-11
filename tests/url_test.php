<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/helpers/url.php';
require_once __DIR__ . '/../app/helpers/public_data.php';

$failures = [];
$assert = static function (bool $condition, string $message) use (&$failures): void {
    if (!$condition) {
        $failures[] = $message;
    }
};

$GLOBALS['appConfig'] = ['base_url' => 'https://example.test'];
$assert(appBasePath() === '', 'Root deployment has an empty base path');
$assert(appUrl('/') === '/', 'Root URL resolves to the domain root');
$assert(appUrl('/login.php?next=1') === '/login.php?next=1', 'Root URL preserves path and query');

$GLOBALS['appConfig'] = ['base_url' => 'https://example.test/marketplace'];
$assert(appBasePath() === '/marketplace', 'Subfolder deployment path is derived from APP_BASE_URL');
$assert(appUrl('/') === '/marketplace/', 'Subfolder root URL is prefixed');
$assert(appUrl('/admin/index.php') === '/marketplace/admin/index.php', 'Subfolder internal route is prefixed');
$assert(appUrl('/assets/css/app.css') === '/marketplace/assets/css/app.css', 'Subfolder CSS asset URL is prefixed');
$assert(appUrl('/assets/js/app.js') === '/marketplace/assets/js/app.js', 'Subfolder JavaScript asset URL is prefixed');
$assert(appUrl('/#categorias') === '/marketplace/#categorias', 'Subfolder home-page anchors are prefixed');
$assert(appUrl('/uploads/profissionais/photo.webp') === '/marketplace/uploads/profissionais/photo.webp', 'Subfolder upload URL is prefixed');
$assert(
    publicProfessionalPhoto('/uploads/profissionais/' . str_repeat('a', 64) . '.webp')
        === '/marketplace/uploads/profissionais/' . str_repeat('a', 64) . '.webp',
    'Generated professional image URLs include the configured subfolder'
);

foreach (['//example.net/path', 'https://example.net/path', '/../../outside'] as $invalidPath) {
    try {
        appUrl($invalidPath);
        $assert(false, 'Unsafe internal URL is rejected: ' . $invalidPath);
    } catch (InvalidArgumentException) {
        $assert(true, 'Unsafe internal URL is rejected');
    }
}

if ($failures !== []) {
    foreach ($failures as $failure) {
        fwrite(STDERR, 'FAIL: ' . $failure . PHP_EOL);
    }
    exit(1);
}

echo "URL generation tests passed." . PHP_EOL;
