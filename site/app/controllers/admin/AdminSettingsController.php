<?php
declare(strict_types=1);

/** Site settings, SMS panel, panel users, own profile, database backup and manual cron. */
final class AdminSettingsController extends AdminBase
{
    /** Secrets are never echoed back to the browser; an empty field keeps the stored value. */
    private const SECRETS = ['sms_api_key', 'sms_password', 'zarinpal_merchant'];
    /** Keys only the owner (role admin) may change. */
    private const OWNER_ONLY = ['zarinpal_merchant', 'zarinpal_sandbox', 'admin_2fa', 'maintenance', 'enamad_code', 'google_verify'];

    private const BOOLS = ['booking_enabled', 'auto_confirm', 'deposit_enabled', 'trusted_skip_deposit', 'cashback_enabled', 'cycle_reminder_enabled',
        'birthday_sms_enabled', 'review_request_enabled', 'shop_enabled', 'zarinpal_sandbox', 'sms_notify_admin_new_booking', 'admin_2fa', 'maintenance'];
    private const INTS = ['booking_days_ahead' => [1, 120], 'booking_min_notice_min' => [0, 2880], 'slot_step_min' => [5, 60], 'cancel_window_hours' => [0, 72],
        'reschedule_window_hours' => [0, 72], 'hold_minutes' => [5, 60], 'max_group_size' => [1, 8], 'deposit_value' => [0, 10_000_000], 'deposit_min_total' => [0, 100_000_000],
        'trusted_after_visits' => [0, 100], 'no_show_block_after' => [0, 20], 'cashback_pct' => [0, 50], 'points_per_1000' => [0, 100], 'referral_bonus' => [0, 10_000_000],
        'birthday_discount_pct' => [0, 90], 'prescription_discount_pct' => [0, 90], 'prescription_delay_min' => [0, 1440], 'shipping_post' => [0, 10_000_000],
        'shipping_courier' => [0, 10_000_000], 'free_shipping_over' => [0, 1_000_000_000], 'low_stock_threshold' => [0, 1000]];
    private const ENUMS = ['deposit_mode' => ['percent', 'fixed'], 'deposit_refund_on_cancel' => ['wallet', 'none'], 'sms_driver' => ['log', 'kavenegar', 'ippanel', 'melipayamak', 'smsir']];

    private function isOwner(): bool
    {
        return ($this->me['role'] ?? '') === 'admin';
    }

    /** Validate and store a subset of settings keys from POST. */
    private function save(array $keys): void
    {
        $defaults = Settings::defaults();
        $out = [];
        foreach ($keys as $k) {
            if (!array_key_exists($k, $defaults)) continue;
            if (in_array($k, self::OWNER_ONLY, true) && !$this->isOwner()) continue;
            if (in_array($k, self::BOOLS, true)) { $out[$k] = $this->checkbox($k) ? '1' : '0'; continue; }
            if (!array_key_exists($k, $_POST)) continue;
            $v = trim((string)$_POST[$k]);
            if (in_array($k, self::SECRETS, true) && $v === '') continue;
            if (isset(self::INTS[$k])) { [$lo, $hi] = self::INTS[$k]; $out[$k] = (string)max($lo, min($hi, (int)preg_replace('/\D/', '', en_digits($v)))); continue; }
            if (isset(self::ENUMS[$k])) { if (in_array($v, self::ENUMS[$k], true)) $out[$k] = $v; continue; }
            switch ($k) {
                case 'phone': case 'whatsapp': case 'sms_admin_mobile':
                    $out[$k] = mb_substr(preg_replace('/[^\d+\-\s]/', '', en_digits($v)), 0, 30); break;
                case 'instagram': case 'telegram':
                    $v = ltrim($v, '@'); $out[$k] = preg_match('/^[A-Za-z0-9._]{0,60}$/', $v) ? $v : ''; break;
                case 'map_url':
                    $out[$k] = preg_match('~^https://~i', $v) ? mb_substr($v, 0, 500) : ''; break;
                case 'zarinpal_merchant':
                    $out[$k] = preg_match('/^[0-9a-f\-]{36}$/i', $v) ? strtolower($v) : (Settings::get($k) ?? ''); break;
                case 'enamad_code':
                    // Rebuild the trust-seal snippet from its id/code only, so no arbitrary HTML is stored.
                    if ($v === '') { $out[$k] = ''; break; }
                    if (preg_match('/id=(\d+)/i', $v, $a) && preg_match('/code=([A-Za-z0-9]+)/i', $v, $b)) {
                        $q = 'id=' . $a[1] . '&amp;Code=' . $b[1];
                        $out[$k] = '<a referrerpolicy="origin" target="_blank" rel="noopener" href="https://trustseal.enamad.ir/?' . $q . '"><img referrerpolicy="origin" src="https://trustseal.enamad.ir/logo.aspx?' . $q . '" alt="نماد اعتماد الکترونیکی" width="100" height="100" loading="lazy"></a>';
                    } else flash('error', 'کد اینماد شناخته نشد؛ همان کدی را که اینماد داده کامل بچسبانید.');
                    break;
                case 'google_verify':
                    $out[$k] = preg_match('/^[A-Za-z0-9_\-]{0,100}$/', $v) ? $v : ''; break;
                default:
                    $out[$k] = mb_substr(strip_tags($v), 0, 2000);
            }
        }
        Settings::setMany($out);
    }

    public function settings(): void
    {
        $this->guard('settings');
        $groups = [
            'general' => ['site_name', 'site_tagline', 'site_description', 'phone', 'whatsapp', 'instagram', 'telegram', 'city', 'district', 'address', 'map_url', 'hours_text', 'theme_hero_title', 'theme_hero_text', 'meta_keywords'],
            'booking' => ['booking_enabled', 'auto_confirm', 'booking_days_ahead', 'booking_min_notice_min', 'slot_step_min', 'cancel_window_hours', 'reschedule_window_hours', 'hold_minutes', 'max_group_size', 'no_show_block_after'],
            'deposit' => ['deposit_enabled', 'deposit_mode', 'deposit_value', 'deposit_min_total', 'trusted_skip_deposit', 'trusted_after_visits', 'deposit_refund_on_cancel'],
            'loyalty' => ['cashback_enabled', 'cashback_pct', 'points_per_1000', 'referral_bonus', 'cycle_reminder_enabled', 'birthday_sms_enabled', 'birthday_discount_pct', 'prescription_discount_pct', 'prescription_delay_min', 'review_request_enabled'],
            'shop' => ['shop_enabled', 'shipping_post', 'shipping_courier', 'free_shipping_over', 'courier_cities', 'low_stock_threshold'],
            'payment' => ['zarinpal_merchant', 'zarinpal_sandbox'],
            'security' => ['admin_2fa', 'maintenance', 'enamad_code', 'google_verify'],
        ];
        $tab = (string)input('tab', 'general');
        if (!isset($groups[$tab])) $tab = 'general';
        if (is_post()) {
            $this->save($groups[$tab]);
            if ($tab === 'general') {
                foreach (['logo' => 600, 'hero_image' => 2000] as $f => $w) {
                    if (!empty($_FILES[$f]['name'])) {
                        $p = $this->upload($f, 'brand', (string)Settings::get($f), $w);
                        if ($p) Settings::set($f, $p);
                    }
                }
                if (!empty($_POST['logo_remove'])) Settings::set('logo', '');
            }
            log_activity('admin.settings', $tab);
            flash('ok', 'تنظیمات ذخیره شد.');
            redirect(url('admin/settings', ['tab' => $tab]));
        }
        $this->view('settings', ['pageTitle' => 'تنظیمات', 'tab' => $tab, 's' => Settings::all(), 'owner' => $this->isOwner(),
            'payState' => (new Zarinpal())->state()], 'settings');
    }

    public function sms(): void
    {
        $this->guard('sms');
        if (is_post()) {
            $act = (string)input('act');
            if ($act === 'config') {
                $this->save(['sms_driver', 'sms_sender', 'sms_api_key', 'sms_username', 'sms_password', 'sms_admin_mobile', 'sms_notify_admin_new_booking']);
                flash('ok', 'تنظیمات پیامک ذخیره شد.');
            } elseif ($act === 'tpl') {
                foreach ((array)($_POST['tpl'] ?? []) as $key => $t) {
                    if (!is_array($t)) continue;
                    $body = mb_substr(trim((string)($t['body'] ?? '')), 0, 700);
                    if ($body === '') continue;
                    DB::run('UPDATE sms_templates SET body=?, pattern_code=?, active=? WHERE `key`=?', [
                        $body, mb_substr(preg_replace('/[^A-Za-z0-9_\-]/', '', (string)($t['pattern'] ?? '')), 0, 60) ?: null, !empty($t['active']) || $key === 'otp' ? 1 : 0, (string)$key,
                    ]);
                }
                flash('ok', 'متن پیامک‌ها ذخیره شد.');
            } elseif ($act === 'reset') {
                foreach (Sms::defaultTemplates() as [$k, $title, $body]) if ($k === input('key')) DB::run('UPDATE sms_templates SET body=? WHERE `key`=?', [$body, $k]);
                flash('ok', 'متن پیش‌فرض برگشت.');
            } elseif ($act === 'test') {
                $m = normalize_mobile((string)input('mobile', ''));
                if (!$m) flash('error', 'شماره موبایل معتبر نیست.');
                elseif (!RateLimiter::hit('smstest|' . Auth::id(), 10, 3600)) flash('error', 'تعداد تست زیاد است.');
                else {
                    $ok = Sms::raw($m, 'پیامک آزمایشی ' . Settings::get('site_name') . ' — اتصال پنل پیامک درست است.');
                    flash($ok ? 'ok' : 'error', $ok ? 'پیامک آزمایشی ارسال شد.' : 'ارسال ناموفق؛ پاسخ سرویس را در «گزارش فعالیت › پیامک‌ها» ببینید.');
                }
            } elseif ($act === 'credit') {
                try {
                    $r = Sms::driver()->credit();
                } catch (Throwable $e) {
                    $r = ['ok' => false, 'response' => $e->getMessage()];
                }
                flash($r['ok'] ? 'ok' : 'error', $r['ok'] ? (string)$r['response'] : 'دریافت اعتبار ناموفق: ' . str_limit((string)$r['response'], 160));
            }
            log_activity('admin.sms.' . $act);
            redirect(url('admin/sms'));
        }
        $this->view('sms', ['pageTitle' => 'پنل پیامک', 's' => Settings::all(),
            'templates' => DB::all('SELECT * FROM sms_templates ORDER BY FIELD(`key`,' . implode(',', array_map(fn($t) => DB::pdo()->quote($t[0]), Sms::defaultTemplates())) . ')'),
            'stats' => DB::one("SELECT SUM(status='sent') ok, SUM(status<>'sent') bad FROM sms_logs WHERE created_at >= NOW() - INTERVAL 30 DAY"),
        ], 'sms');
    }

    public function users(): void
    {
        $me = $this->guard('users');
        $roles = ['admin' => 'مدیر کل', 'manager' => 'مدیر', 'reception' => 'پذیرش', 'barber' => 'آرایشگر'];
        if (is_post()) {
            $act = (string)input('act');
            if ($act === 'create') {
                $mobile = normalize_mobile((string)input('mobile', ''));
                $role = (string)input('role');
                $pass = (string)input('password', '');
                if (!$mobile || !isset($roles[$role])) { flash('error', 'موبایل و نقش را درست وارد کنید.'); redirect(url('admin/users')); }
                if (mb_strlen($pass) < 10) { flash('error', 'رمز عبور حداقل ۱۰ کاراکتر باشد.'); redirect(url('admin/users')); }
                $u = DB::one('SELECT * FROM users WHERE mobile=?', [$mobile]);
                $data = ['role' => $role, 'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'status' => 'active', 'updated_at' => now()];
                if ($name = mb_substr(trim((string)input('name', '')), 0, 100)) $data['name'] = $name;
                if ($u) {
                    if ($u['role'] !== 'customer') { flash('error', 'این شماره قبلا کاربر پنل است.'); redirect(url('admin/users')); }
                    DB::update('users', $data, 'id=?', [$u['id']]);
                    $uid = (int)$u['id'];
                } else {
                    $uid = DB::insert('users', $data + ['mobile' => $mobile, 'referral_code' => Auth::newReferralCode(), 'created_at' => now()]);
                }
                if ($role === 'barber' && ($sid = input_int('staff_id')) && !DB::val('SELECT user_id FROM staff WHERE id=?', [$sid])) DB::update('staff', ['user_id' => $uid], 'id=?', [$sid]);
                log_activity('admin.users.create', '#' . $uid . ' ' . $role);
                flash('ok', 'کاربر پنل ساخته شد.');
            } else {
                $uid = input_int('id');
                $u = DB::one("SELECT * FROM users WHERE id=? AND role<>'customer'", [$uid]);
                if (!$u) abort(404);
                if ($uid === (int)$me['id'] && $act !== 'password') { flash('error', 'نقش یا وضعیت حساب خودتان را از اینجا نمی‌توانید تغییر دهید.'); redirect(url('admin/users')); }
                if ($act === 'role' && isset($roles[(string)input('role')])) DB::update('users', ['role' => input('role'), 'updated_at' => now()], 'id=?', [$uid]);
                if ($act === 'block') DB::update('users', ['status' => $u['status'] === 'blocked' ? 'active' : 'blocked', 'updated_at' => now()], 'id=?', [$uid]);
                if ($act === 'revoke') { DB::update('users', ['role' => 'customer', 'password_hash' => null, 'updated_at' => now()], 'id=?', [$uid]); DB::run('UPDATE staff SET user_id=NULL WHERE user_id=?', [$uid]); }
                if ($act === 'password') {
                    $pass = (string)input('password', '');
                    if (mb_strlen($pass) < 10) { flash('error', 'رمز عبور حداقل ۱۰ کاراکتر باشد.'); redirect(url('admin/users')); }
                    DB::update('users', ['password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'updated_at' => now()], 'id=?', [$uid]);
                    if ($uid === (int)$me['id']) Auth::login(DB::find('users', $uid));
                }
                // Changing role/status/password changes the session version, so the user is signed out everywhere.
                log_activity('admin.users.' . $act, '#' . $uid);
                flash('ok', 'ذخیره شد.');
            }
            redirect(url('admin/users'));
        }
        $this->view('users', ['pageTitle' => 'کاربران پنل', 'roles' => $roles, 'meId' => (int)$me['id'],
            'rows' => DB::all("SELECT u.*, s.name sname FROM users u LEFT JOIN staff s ON s.user_id=u.id WHERE u.role<>'customer' ORDER BY FIELD(u.role,'admin','manager','reception','barber'), u.id"),
            'freeStaff' => DB::all('SELECT id, name FROM staff WHERE user_id IS NULL AND active=1 ORDER BY sort'),
        ], 'users');
    }

    public function profile(): void
    {
        $me = $this->guard('dashboard');
        if (is_post()) {
            $name = mb_substr(trim((string)input('name', '')), 0, 100);
            $data = ['name' => $name ?: $me['name'], 'updated_at' => now()];
            $new = (string)input('new_password', '');
            if ($new !== '') {
                if (!RateLimiter::hit('pwchange|' . $me['id'], 5, 900)) { flash('error', 'تلاش زیاد؛ ۱۵ دقیقه دیگر.'); redirect(url('admin/profile')); }
                if (!password_verify((string)input('current_password', ''), (string)$me['password_hash'])) { flash('error', 'رمز فعلی درست نیست.'); redirect(url('admin/profile')); }
                if (mb_strlen($new) < 10) { flash('error', 'رمز جدید حداقل ۱۰ کاراکتر باشد.'); redirect(url('admin/profile')); }
                if ($new !== (string)input('new_password2', '')) { flash('error', 'تکرار رمز جدید یکسان نیست.'); redirect(url('admin/profile')); }
                $data['password_hash'] = password_hash($new, PASSWORD_DEFAULT);
            }
            DB::update('users', $data, 'id=?', [$me['id']]);
            if (isset($data['password_hash'])) { Auth::login(DB::find('users', (int)$me['id'])); log_activity('admin.password.change'); }
            flash('ok', isset($data['password_hash']) ? 'رمز عبور تغییر کرد؛ نشست‌های دیگر شما بسته شد.' : 'ذخیره شد.');
            redirect(url('admin/profile'));
        }
        $this->view('profile', ['pageTitle' => 'حساب من', 'u' => $me,
            'recent' => DB::all("SELECT * FROM activity_logs WHERE user_id=? AND action LIKE 'admin.login%' ORDER BY id DESC LIMIT 8", [$me['id']])], '');
    }

    /** Streams a gzip SQL dump of the database (owner only). */
    public function backup(): void
    {
        $this->guard('settings');
        if (!$this->isOwner()) abort(403, 'پشتیبان‌گیری فقط برای مدیر کل مجاز است.');
        if (!RateLimiter::hit('backup|' . Auth::id(), 6, 3600)) abort(429, 'درخواست زیاد؛ کمی بعد.');
        log_activity('admin.backup');
        @set_time_limit(300);
        $pdo = DB::pdo();
        $skipData = ['rate_limits', 'otp_codes'];
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/gzip');
        header('Content-Disposition: attachment; filename="backup-' . date('Ymd-His') . '.sql.gz"');
        header('Cache-Control: no-store');
        $gz = function_exists('deflate_init') ? deflate_init(ZLIB_ENCODING_GZIP, ['level' => 6]) : null;
        $out = function (string $s) use ($gz) { echo $gz ? deflate_add($gz, $s, ZLIB_NO_FLUSH) : $s; };
        $out("-- Backup " . date('c') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
        foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) {
            $create = $pdo->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1];
            $out("DROP TABLE IF EXISTS `$t`;\n$create;\n\n");
            if (in_array($t, $skipData, true)) continue;
            // Unbuffered: big log tables stream row by row instead of filling a 128 MB memory_limit.
            $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
            $st = $pdo->query("SELECT * FROM `$t`", PDO::FETCH_NUM);
            $batch = [];
            while ($row = $st->fetch()) {
                $batch[] = '(' . implode(',', array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), $row)) . ')';
                if (count($batch) >= 200) { $out("INSERT INTO `$t` VALUES\n" . implode(",\n", $batch) . ";\n"); $batch = []; }
            }
            if ($batch) $out("INSERT INTO `$t` VALUES\n" . implode(",\n", $batch) . ";\n");
            $st->closeCursor();
            $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
            $out("\n");
        }
        $out("SET FOREIGN_KEY_CHECKS=1;\n");
        if ($gz) echo deflate_add($gz, '', ZLIB_FINISH);
        exit;
    }

    public function runCron(): void
    {
        $this->guard('settings');
        $log = Cron::run();
        log_activity('admin.cron.manual');
        $errors = array_filter($log, fn($v) => is_string($v) && str_starts_with($v, 'error'));
        flash($errors ? 'error' : 'ok', $errors ? 'کارهای زمان‌بندی اجرا شد ولی خطا داشت: ' . implode('، ', array_keys($errors)) : 'کارهای زمان‌بندی (یادآوری‌ها، انقضاها و…) اجرا شد.');
        redirect(url('admin'));
    }
}
