<?php

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$publicRoot = realpath(__DIR__);
$requestedPath = is_string($path) ? str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($path, '/\\')) : '';
$filePath = $publicRoot === false
    ? false
    : realpath($publicRoot . DIRECTORY_SEPARATOR . $requestedPath);

if (
    $publicRoot !== false
    && $filePath !== false
    && str_starts_with($filePath, $publicRoot . DIRECTORY_SEPARATOR)
    && is_file($filePath)
) {
    return false;
}

require __DIR__ . '/index.php';
