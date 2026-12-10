<?php
declare(strict_types=1);

/*
 * Loads local settings from the project-root .env file.
 * Never commit .env to GitHub. Commit .env.example instead.
 */
$envFile = dirname(__DIR__) . '/.env';

if (is_file($envFile)) {
    $envValues = parse_ini_file($envFile, false, INI_SCANNER_RAW);
    if (is_array($envValues)) {
        foreach ($envValues as $key => $value) {
            $_ENV[$key] = (string) $value;
        }
    }
}

final class Database
{
    public static function connect(): PDO
    {
        $host = $_ENV['DB_HOST'] ?? '127.0.0.1';
        $port = $_ENV['DB_PORT'] ?? '3306';
        $name = $_ENV['DB_NAME'] ?? 'autoline_db';
        $user = $_ENV['DB_USER'] ?? 'root';
        $pass = $_ENV['DB_PASS'] ?? '';

        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";

        return new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
}
