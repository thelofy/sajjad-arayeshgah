<?php
/**
 * Scheduled jobs. Set a cron job in your host panel every 5 minutes:
 *   php /home/USER/public_html/cron.php
 * or, if CLI PHP is not available:
 *   curl -s "https://your-site.ir/cron.php?key=CRON_KEY" > /dev/null
 * The key is in app/config.php (app.cron_key).
 */
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    $key = (string)($_GET['key'] ?? '');
    if ($key === '' || !hash_equals((string)config('app.cron_key', ''), $key)) {
        http_response_code(403);
        exit('forbidden');
    }
    header('Content-Type: application/json; charset=utf-8');
}
@set_time_limit(120);
echo json_encode(Cron::run(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), "\n";
