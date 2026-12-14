<?php
/**
 * Web installer. Creates app/config.php, the database tables, base data and the admin account.
 * After a successful install it refuses to run again (delete app/config.php to reinstall).
 */
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('STORAGE_PATH', APP_PATH . '/storage');
define('UPLOAD_PATH', BASE_PATH . '/uploads');
date_default_timezone_set('Asia/Tehran');
mb_internal_encoding('UTF-8');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');

$installed = is_file(APP_PATH . '/config.php');

spl_autoload_register(function (string $class): void {
    foreach (['core', 'services', 'services/sms', 'services/payment', 'database'] as $d) {
        $f = APP_PATH . '/' . $d . '/' . $class . '.php';
        if (is_file($f)) { require $f; return; }
    }
});
require APP_PATH . '/core/helpers.php';

session_name('BSINST');
session_start();
if (empty($_SESSION['itok'])) $_SESSION['itok'] = bin2hex(random_bytes(16));

$checks = [
    'PHP 8.1 یا بالاتر' => PHP_VERSION_ID >= 80100,
    'PDO MySQL' => extension_loaded('pdo_mysql'),
    'mbstring' => extension_loaded('mbstring'),
    'cURL (درگاه و پیامک)' => extension_loaded('curl'),
    'GD (پردازش تصویر)' => extension_loaded('gd'),
    'fileinfo' => extension_loaded('fileinfo'),
    'پوشه app/storage قابل نوشتن' => is_writable(STORAGE_PATH),
    'پوشه uploads قابل نوشتن' => is_writable(UPLOAD_PATH),
    'پوشه app قابل نوشتن (ساخت config.php)' => is_writable(APP_PATH),
];
$allOk = !in_array(false, $checks, true);

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
$guessUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/install/index.php'))), '/');

$errors = [];
$done = false;
$v = fn($k, $d = '') => htmlspecialchars((string)($_POST[$k] ?? $d), ENT_QUOTES, 'UTF-8');

if (!$installed && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['itok'], (string)($_POST['itok'] ?? ''))) $errors[] = 'نشست منقضی شده؛ صفحه را دوباره باز کنید.';
    $db = [
        'host' => trim((string)($_POST['db_host'] ?? 'localhost')),
        'port' => (int)($_POST['db_port'] ?? 3306) ?: 3306,
        'name' => trim((string)($_POST['db_name'] ?? '')),
        'user' => trim((string)($_POST['db_user'] ?? '')),
        'pass' => (string)($_POST['db_pass'] ?? ''),
    ];
    $siteUrl = rtrim(trim((string)($_POST['site_url'] ?? $guessUrl)), '/');
    $adminName = trim((string)($_POST['admin_name'] ?? ''));
    $adminMobile = normalize_mobile((string)($_POST['admin_mobile'] ?? ''));
    $adminPass = (string)($_POST['admin_pass'] ?? '');
    $siteName = trim((string)($_POST['site_name'] ?? ''));
    if (!$allOk) $errors[] = 'پیش‌نیازهای سرور کامل نیست.';
    if ($db['name'] === '' || $db['user'] === '') $errors[] = 'نام دیتابیس و نام کاربری دیتابیس را وارد کنید.';
    if (!filter_var($siteUrl, FILTER_VALIDATE_URL)) $errors[] = 'آدرس سایت معتبر نیست.';
    if (!$adminMobile) $errors[] = 'موبایل مدیر معتبر نیست.';
    if (mb_strlen($adminPass) < 10) $errors[] = 'رمز مدیر حداقل ۱۰ نویسه باشد.';

    if (!$errors) {
        try {
            $pdo = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $db['host'], $db['port'], $db['name']), $db['user'], $db['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci, time_zone = '+03:30'");
            $GLOBALS['config'] = ['db' => $db, 'app' => ['url' => $siteUrl, 'key' => bin2hex(random_bytes(32)), 'debug' => false]];
            DB::setPdo($pdo);
            $sql = (string)file_get_contents(APP_PATH . '/database/schema.sql');
            $sql = preg_replace('/^--.*$/m', '', $sql);
            foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) $pdo->exec($stmt);
            Seeder::base();
            if (!empty($_POST['demo'])) Seeder::demo();
            if ($siteName !== '') Settings::setMany(['site_name' => $siteName]);
            if (!empty($_POST['zp_merchant'])) Settings::setMany(['zarinpal_merchant' => trim((string)$_POST['zp_merchant']), 'zarinpal_sandbox' => '0']);
            Settings::setMany(['sms_admin_mobile' => $adminMobile]);
            $exists = DB::one('SELECT id FROM users WHERE mobile=?', [$adminMobile]);
            $hash = password_hash($adminPass, PASSWORD_DEFAULT);
            if ($exists) DB::update('users', ['name' => $adminName ?: 'مدیر', 'role' => 'admin', 'password_hash' => $hash, 'status' => 'active'], 'id=?', [$exists['id']]);
            else DB::insert('users', ['mobile' => $adminMobile, 'name' => $adminName ?: 'مدیر', 'role' => 'admin', 'password_hash' => $hash, 'referral_code' => strtoupper(bin2hex(random_bytes(3))), 'created_at' => date('Y-m-d H:i:s')]);

            $cronKey = bin2hex(random_bytes(16));
            $config = "<?php\n// Generated by the installer on " . date('Y-m-d H:i') . ". Keep this file private.\nreturn " . var_export([
                'db' => $db,
                'app' => ['url' => $siteUrl, 'key' => $GLOBALS['config']['app']['key'], 'debug' => false, 'cron_key' => $cronKey,
                    // Behind ArvanCloud/Cloudflare: the header that carries the visitor's IP, e.g. 'AR-Real-IP' or 'CF-Connecting-IP'.
                    'proxy_header' => ''],
            ], true) . ";\n";
            if (file_put_contents(APP_PATH . '/config.php', $config, LOCK_EX) === false) throw new RuntimeException('نوشتن app/config.php ممکن نشد.');
            @chmod(APP_PATH . '/config.php', 0640);
            @unlink(STORAGE_PATH . '/cache/settings.json');
            $done = true;
            $_SESSION = [];
        } catch (Throwable $e) {
            $errors[] = 'خطا: ' . $e->getMessage();
        }
    }
}
?><!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>نصب سامانه نوبت‌دهی</title>
<link rel="stylesheet" href="../assets/css/install.css">
</head>
<body>
<main class="inst">
  <h1>نصب سامانه نوبت‌دهی و فروشگاه</h1>
<?php if ($installed && !$done): ?>
  <div class="box ok"><p>سامانه قبلا نصب شده است. برای امنیت، پوشه <code>install</code> را از هاست حذف کنید.</p><p><a href="../admin/login">ورود به پنل مدیریت</a></p></div>
<?php elseif ($done): ?>
  <div class="box ok">
    <h2>نصب با موفقیت انجام شد</h2>
    <ol>
      <li><strong>همین حالا پوشه <code>install</code> را از هاست حذف کنید.</strong></li>
      <li>در کنترل پنل هاست یک Cron Job هر ۵ دقیقه بسازید:<br><code dir="ltr">*/5 * * * * curl -s "<?= htmlspecialchars($siteUrl) ?>/cron.php?key=<?= htmlspecialchars($cronKey) ?>" >/dev/null</code><br>یا: <code dir="ltr">php <?= htmlspecialchars(BASE_PATH) ?>/cron.php</code></li>
      <li>از پنل مدیریت، بخش «تنظیمات» مرچنت زرین‌پال و پنل پیامک را وارد کنید.</li>
    </ol>
    <p><a class="btn" href="../admin/login">ورود به پنل مدیریت</a></p>
  </div>
<?php else: ?>
  <section class="box">
    <h2>بررسی سرور</h2>
    <ul class="checks">
      <?php foreach ($checks as $label => $ok): ?><li class="<?= $ok ? 'y' : 'n' ?>"><?= $ok ? '✓' : '✗' ?> <?= htmlspecialchars($label) ?></li><?php endforeach; ?>
    </ul>
  </section>
  <?php if ($errors): ?><div class="box err"><?php foreach ($errors as $e): ?><p><?= htmlspecialchars($e) ?></p><?php endforeach; ?></div><?php endif; ?>
  <form method="post" class="box" autocomplete="off">
    <input type="hidden" name="itok" value="<?= htmlspecialchars($_SESSION['itok']) ?>">
    <h2>دیتابیس</h2>
    <p class="hint">در کنترل پنل هاست (cPanel یا DirectAdmin) بخش MySQL Databases یک دیتابیس و کاربر بسازید و کاربر را با همه دسترسی‌ها به دیتابیس وصل کنید.</p>
    <div class="grid">
      <label>میزبان<input name="db_host" value="<?= $v('db_host', 'localhost') ?>" dir="ltr"></label>
      <label>پورت<input name="db_port" value="<?= $v('db_port', '3306') ?>" dir="ltr"></label>
      <label>نام دیتابیس<input name="db_name" value="<?= $v('db_name') ?>" dir="ltr" required></label>
      <label>نام کاربری دیتابیس<input name="db_user" value="<?= $v('db_user') ?>" dir="ltr" required></label>
      <label>رمز دیتابیس<input type="password" name="db_pass" dir="ltr"></label>
    </div>
    <h2>سایت</h2>
    <div class="grid">
      <label>آدرس سایت<input name="site_url" value="<?= $v('site_url', $guessUrl) ?>" dir="ltr" required></label>
      <label>نام آرایشگاه<input name="site_name" value="<?= $v('site_name') ?>" placeholder="مثلا: استودیو آراستگی"></label>
      <label>مرچنت کد زرین‌پال (اختیاری)<input name="zp_merchant" value="<?= $v('zp_merchant') ?>" dir="ltr" placeholder="xxxxxxxx-xxxx-..."></label>
    </div>
    <h2>حساب مدیر</h2>
    <div class="grid">
      <label>نام<input name="admin_name" value="<?= $v('admin_name') ?>"></label>
      <label>موبایل<input name="admin_mobile" value="<?= $v('admin_mobile') ?>" dir="ltr" required inputmode="tel"></label>
      <label>رمز عبور (حداقل ۱۰ نویسه)<input type="password" name="admin_pass" dir="ltr" required minlength="10"></label>
    </div>
    <label class="chk"><input type="checkbox" name="demo" value="1" checked> نصب اطلاعات نمونه (خدمات، آرایشگران، محصولات؛ بعدا قابل ویرایش و حذف)</label>
    <button class="btn" <?= $allOk ? '' : 'disabled' ?>>نصب</button>
  </form>
<?php endif; ?>
</main>
</body>
</html>
