<?php

declare(strict_types=1);

require_once __DIR__ . '/app.php';

function getDatabaseConnection(): PDO
{
    static $connection = null;

    if ($connection instanceof PDO) {
        return $connection;
    }

    $host = envValue('DB_HOST', '127.0.0.1');
    $port = envValue('DB_PORT', '3306');
    $database = envValue('DB_DATABASE', '');
    $username = envValue('DB_USERNAME', '');
    $password = envValue('DB_PASSWORD', '');
    $charset = envValue('DB_CHARSET', 'utf8mb4');

    if ($database === '' || $username === '') {
        throw new RuntimeException('Configuracao do banco de dados incompleta.');
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $host, $port, $database, $charset);

    $connection = new PDO($dsn, (string) $username, (string) $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4',
    ]);

    $connection->exec('SET SESSION sql_mode = "STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION"');
    $connection->exec("SET time_zone = '+00:00'");

    return $connection;
}
