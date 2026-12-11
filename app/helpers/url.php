<?php

declare(strict_types=1);

function appBasePath(?string $baseUrl = null): string
{
    if ($baseUrl === null) {
        $baseUrl = (string) ($GLOBALS['appConfig']['base_url'] ?? '');
    }

    if ($baseUrl === '') {
        return '';
    }

    $parts = parse_url($baseUrl);
    if (
        $parts === false
        || !in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)
        || empty($parts['host'])
        || isset($parts['user'])
        || isset($parts['pass'])
        || isset($parts['query'])
        || isset($parts['fragment'])
    ) {
        throw new RuntimeException('APP_BASE_URL precisa ser uma URL HTTP(S) válida, sem credenciais, query ou fragmento.');
    }

    $path = (string) ($parts['path'] ?? '');
    $decodedPath = rawurldecode($path);
    if (
        str_contains($decodedPath, '\\')
        || preg_match('/[\x00-\x20\x7f]/', $decodedPath)
        || str_contains($path, '//')
        || in_array('.', explode('/', trim($decodedPath, '/')), true)
        || in_array('..', explode('/', trim($decodedPath, '/')), true)
    ) {
        throw new RuntimeException('APP_BASE_URL contém um caminho inválido.');
    }

    $path = trim($path, '/');

    return $path === '' ? '' : '/' . $path;
}

function appUrl(string $path = '/'): string
{
    if (
        preg_match('/[\r\n\x00]/', $path)
        || preg_match('#^(?:[a-z][a-z0-9+.-]*:)?//#i', $path)
        || str_contains($path, '\\')
    ) {
        throw new InvalidArgumentException('A URL interna informada é inválida.');
    }

    $pathPart = parse_url($path, PHP_URL_PATH);
    if ($pathPart === false) {
        throw new InvalidArgumentException('A URL interna informada é inválida.');
    }
    $decodedPath = rawurldecode((string) $pathPart);
    if (
        in_array('.', explode('/', trim($decodedPath, '/')), true)
        || in_array('..', explode('/', trim($decodedPath, '/')), true)
    ) {
        throw new InvalidArgumentException('A URL interna não pode sair da aplicação.');
    }

    return appBasePath() . '/' . ltrim($path, '/');
}
