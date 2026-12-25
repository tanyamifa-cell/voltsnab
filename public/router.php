<?php
declare(strict_types=1);

// Встроенный сервер PHP: статику из public отдаём напрямую, остальное — фронт-контроллеру.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = __DIR__ . $path;

if ($path !== '/' && is_file($file)) {
    return false;
}

require __DIR__ . '/index.php';
