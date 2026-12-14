<?php
// Local development router for `php -S` (Apache uses site/.htaccess in production).
$root = dirname(__DIR__) . '/site';
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
// Mirror the .htaccess protections.
if (preg_match('~^/(app|tools)(/|$)|/\.|\.(sql|log|md|ini|lock)$~i', $path)) { http_response_code(403); exit('Forbidden'); }
if (str_starts_with($path, '/uploads/') && preg_match('~\.(php|phtml|phar)~i', $path)) { http_response_code(403); exit('Forbidden'); }
$file = $root . $path;
if ($path !== '/' && is_file($file)) {
    if (str_ends_with($path, '.php') && !str_starts_with($path, '/install/')) { http_response_code(403); exit('Forbidden'); }
    if (str_starts_with($path, '/install/')) { chdir(dirname($file)); require $file; return true; }
    if (str_ends_with($path, '.js')) { header('Content-Type: text/javascript; charset=utf-8'); header('Cache-Control: no-cache'); readfile($file); return true; }
    return false; // static file
}
if (rtrim($path, '/') === '/install') { chdir($root . '/install'); require $root . '/install/index.php'; return true; }
$_SERVER['SCRIPT_NAME'] = '/index.php';
chdir($root);
require $root . '/index.php';
