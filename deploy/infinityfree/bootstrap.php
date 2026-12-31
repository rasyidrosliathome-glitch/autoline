<?php
declare(strict_types=1);

// This file runs before application code, including on pages without a database.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('zend.exception_ignore_args', '1');
error_reporting(E_ALL);
date_default_timezone_set('Asia/Kuala_Lumpur');

function hostedUnavailable(): never
{
    http_response_code(503);
    header('Cache-Control: no-store');
    exit('Autoline is temporarily unavailable.');
}

set_exception_handler(static function (Throwable $error): void {
    // Never send SQL, credentials, paths, form data or stack traces to the client.
    error_log('Autoline: request failed (' . get_class($error) . ').');
    hostedUnavailable();
});

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Cache-Control: no-store, private');

if (strtolower($_SERVER['HTTP_HOST'] ?? '') !== 'autoline.rf.gd') {
    http_response_code(404);
    exit;
}
if (!in_array(strtolower((string) ($_SERVER['HTTPS'] ?? '')), ['on', '1'], true)) {
    // Do not replay submitted passwords, tokens or other POST data over a redirect.
    if (in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)) {
        header('Location: https://autoline.rf.gd/', true, 302);
    } else {
        http_response_code(403);
    }
    exit;
}

define('AUTOLINE_HOSTED', true);
if (!extension_loaded('pdo_mysql') || !extension_loaded('fileinfo') ||
    !is_file(__DIR__ . '/hosting.php')) {
    hostedUnavailable();
}

final class Database
{
    private static array $options;

    public static function configure(): void
    {
        $db = require __DIR__ . '/hosting.php';
        if (($db['enabled'] ?? false) !== true) {
            hostedUnavailable();
        }
        foreach (['host', 'name', 'user', 'password'] as $key) {
            if (!is_string($db[$key] ?? null) || trim($db[$key]) === '') {
                hostedUnavailable();
            }
        }
        if (!preg_match('/\A[a-z0-9.-]+\z/i', $db['host']) ||
            !str_contains($db['host'], '.') || $db['host'] === '127.0.0.1' ||
            !preg_match('/\A[a-z0-9_]+\z/i', $db['name']) ||
            strtolower($db['user']) === 'root') {
            hostedUnavailable();
        }

        define('AUTOLINE_PUBLIC_FORMS', ($db['public_forms'] ?? false) === true);
        self::$options = $db;
    }

    public static function connect(): PDO
    {
        $db = self::$options;
        $pdo = new PDO(
            "mysql:host={$db['host']};port=3306;dbname={$db['name']};charset=utf8mb4",
            $db['user'], $db['password'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
            ]
        );
        $pdo->exec("SET time_zone = '+08:00'");
        return $pdo;
    }
}

Database::configure();
