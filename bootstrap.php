<?php

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

$projectRoot = dirname(__DIR__);
$configPath = $projectRoot . '/config/local.php';

if (!is_file($configPath)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    exit("LifeOS is not configured. Copy config/config.example.php to config/local.php and set your local database credentials.\n");
}

$config = require $configPath;

if (!is_array($config) || !isset($config['database']) || !is_array($config['database'])) {
    throw new RuntimeException('The local configuration file is invalid.');
}

$logPath = $projectRoot . '/storage/logs/app.log';
set_exception_handler(static function (Throwable $exception) use ($logPath): void {
    $message = sprintf(
        "[%s] %s in %s:%d\n%s\n",
        date(DATE_ATOM),
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine(),
        $exception->getTraceAsString()
    );

    if (@error_log($message, 3, $logPath) === false) {
        error_log($message);
    }

    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }

    echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>LifeOS error</title>';
    echo '<body><h1>Something went wrong</h1><p>The error was recorded in the application log.</p></body></html>';
});

$timezone = $config['app']['timezone'] ?? 'UTC';
if (!is_string($timezone) || !in_array($timezone, timezone_identifiers_list(), true)) {
    throw new RuntimeException('The configured application time zone is invalid.');
}
date_default_timezone_set($timezone);

$database = $config['database'];
foreach (['host', 'port', 'database', 'username', 'password'] as $key) {
    if (!array_key_exists($key, $database) || !is_scalar($database[$key])) {
        throw new RuntimeException('The database configuration is missing a required setting.');
    }
}

$dsn = sprintf(
    'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
    $database['host'],
    (int) $database['port'],
    $database['database']
);

$pdo = new PDO($dsn, (string) $database['username'], (string) $database['password'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);

require_once __DIR__ . '/Support/functions.php';

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('LIFEOSSESSID');
session_set_cookie_params([
    'httponly' => true,
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
    'path' => '/',
]);
session_start();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; connect-src 'self' https://api.frankfurter.dev; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");
header('Cache-Control: no-store');
