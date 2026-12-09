<?php
declare(strict_types=1);

function databaseConnection(): PDO
{
    $dsn = getenv('DB_DSN');
    $user = getenv('DB_USER');
    $secret = getenv('DB_PASSWORD');
    if (!$dsn) { // Explicit DSN takes precedence for local/external DB, without it the app currently builds a connection from the hosts managed database settings (currently wasmer)
        $host = getenv('DB_HOST');
        $name = getenv('DB_NAME');
        $port = getenv('DB_PORT') ?: '3306';
        $user = getenv('DB_USERNAME');
        if ($host && $name && $user) {
            $dsn = "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4";
        }
    }
    if (!$dsn || !$user || $secret === false) {
        throw new RuntimeException('Missing database configuration');
    }
    return new PDO($dsn, $user, $secret, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function logAccountFailure(string $operation, Throwable $error): void
{
    // Driver messages can contain connection details. Log only the codes.
    $detail = $error instanceof PDOException
        ? sprintf('SQLSTATE=%s driver=%d', $error->getCode(), $error->errorInfo[1] ?? 0)
        : get_class($error);
    if ($error->getMessage() === 'Missing database configuration') {
        $detail = 'missing database environment settings';
    }
    error_log("Pomodoro $operation failed ($detail).");
}
