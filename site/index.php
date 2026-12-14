<?php
/** Front controller. Every request that is not a real file comes here (see .htaccess). */
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = base_path_url();
if ($base !== '' && str_starts_with($path, $base)) $path = substr($path, strlen($base)) ?: '/';
if (str_starts_with($path, '/index.php')) $path = substr($path, 10) ?: '/';

// Maintenance mode (staff can still use the site)
if (Settings::bool('maintenance') && !Auth::isStaff() && !str_starts_with($path, '/admin') && !str_starts_with($path, '/payment')) {
    http_response_code(503);
    header('Retry-After: 1800');
    View::error(503, 'سایت برای به‌روزرسانی چند دقیقه در دسترس نیست.');
    exit;
}

Cron::pseudo();

$router = new Router();
require APP_PATH . '/routes.php';
$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $path);
