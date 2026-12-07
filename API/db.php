<?php
declare(strict_types=1);

function databaseConnection(): PDO
{
    $dsn = getenv('DB_DSN');
    $user = getenv('DB_USER');
    $secret = getenv('DB_PASSWORD');
    if (!$dsn || !$user || $secret === false) {
        throw new RuntimeException('Missing database configuration');
    }
    return new PDO($dsn, $user, $secret, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
