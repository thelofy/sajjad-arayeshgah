<?php
/**
 * Application bootstrap: config, errors, autoload, session, security headers.
 */
declare(strict_types=1);

define('APP_START', microtime(true));
define('BASE_PATH', dirname(__DIR__));          // public root (site/)
define('APP_PATH', __DIR__);                     // site/app
define('STORAGE_PATH', APP_PATH . '/storage');
define('UPLOAD_PATH', BASE_PATH . '/uploads');

if (PHP_VERSION_ID < 80100) {
    http_response_code(500);
    exit('This application needs PHP 8.1 or newer.');
}

date_default_timezone_set('Asia/Tehran');
mb_internal_encoding('UTF-8');

$configFile = APP_PATH . '/config.php';
if (!is_file($configFile)) {
    // Not installed yet: send to the installer.
    if (PHP_SAPI !== 'cli') {
        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        header('Location: ' . $base . '/install/');
        exit;
    }
    fwrite(STDERR, "config.php missing. Run the web installer first.\n");
    exit(1);
}
$GLOBALS['config'] = require $configFile;

$debug = !empty($GLOBALS['config']['app']['debug']);
if ($debug) {
    // Debug exposes OTP codes and the fake payment gateway. If a development config.php reaches a real
    // server by mistake, switch it off: debug only stays on for a local app.url and a loopback visitor.
    $host = strtolower((string)parse_url((string)($GLOBALS['config']['app']['url'] ?? ''), PHP_URL_HOST));
    $localUrl = in_array($host, ['localhost', '127.0.0.1', '::1', '[::1]'], true) || str_ends_with($host, '.localhost') || str_ends_with($host, '.test');
    $localVisitor = PHP_SAPI === 'cli' || in_array((string)($_SERVER['REMOTE_ADDR'] ?? ''), ['127.0.0.1', '::1'], true);
    if (!$localUrl || !$localVisitor) {
        $debug = false;
        $GLOBALS['config']['app']['debug'] = false;
    }
}
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', STORAGE_PATH . '/logs/php-error.log');

spl_autoload_register(function (string $class): void {
    static $dirs = ['core', 'services', 'services/sms', 'services/payment', 'controllers', 'controllers/admin'];
    $class = basename(str_replace('\\', '/', $class));
    foreach ($dirs as $d) {
        $f = APP_PATH . '/' . $d . '/' . $class . '.php';
        if (is_file($f)) { require $f; return; }
    }
});

require APP_PATH . '/core/helpers.php';

set_exception_handler(function (Throwable $e) use ($debug): void {
    Logger::error($e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() . "\n" . $e->getTraceAsString());
    if (PHP_SAPI === 'cli') { fwrite(STDERR, (string)$e . "\n"); exit(1); }
    if (!headers_sent()) http_response_code(500);
    if ($debug) {
        echo '<pre style="direction:ltr;white-space:pre-wrap">' . e((string)$e) . '</pre>';
    } else {
        View::error(500);
    }
});

if (PHP_SAPI !== 'cli') {
    Session::start();
    send_security_headers();
}
