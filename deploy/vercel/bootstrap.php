<?php
declare(strict_types=1);

define('AUTOLINE_HOSTED', true);
define('AUTOLINE_PUBLIC_FORMS', getenv('AUTOLINE_PUBLIC_FORMS') === '1');
date_default_timezone_set('Asia/Kuala_Lumpur');
set_exception_handler(static function (Throwable $e): void {
    http_response_code(503);
    exit('Autoline is temporarily unavailable.');
});

final class Database
{
    public static function connect(): PDO
    {
        $host = (string)getenv('DB_HOST');
        $port = (int)getenv('DB_PORT');
        $db = (string)getenv('DB_NAME');
        $user = (string)getenv('DB_USER');
        $pass = (string)getenv('DB_PASSWORD');
        if (!preg_match('/\A[a-z0-9.-]+\.[a-z]+\z/i', $host)
            || !preg_match('/\A[a-z0-9_]+\z/i', $db) || $port < 1 || $port > 65535
            || !$user || strtolower($user) === 'root' || $pass === '') {
            throw new RuntimeException('Hosted configuration unavailable');
        }
        $pdo = new PDO("mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 6,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
            PDO::MYSQL_ATTR_SSL_CA => dirname(__DIR__, 2) . '/ca.pem',
            PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => true,
        ]);
        $pdo->exec("SET time_zone = '+08:00'");
        return $pdo;
    }
}

require_once __DIR__ . '/storage.php';
