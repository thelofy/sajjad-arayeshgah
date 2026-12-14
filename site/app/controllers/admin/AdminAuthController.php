<?php
declare(strict_types=1);

/** Staff sign-in: mobile + password, optional SMS second factor. */
final class AdminAuthController
{
    public function login(): void
    {
        if (Auth::isStaff()) redirect(url('admin'));
        $step = !empty($_SESSION['2fa_uid']) && ($_SESSION['2fa_exp'] ?? 0) > time() ? '2fa' : 'pass';
        View::render('admin/login', ['pageTitle' => 'ورود به پنل', 'step' => $step], null);
    }

    public function doLogin(): void
    {
        $mobile = normalize_mobile((string)input('mobile'));
        $pass = (string)($_POST['password'] ?? '');
        $ip = client_ip();
        if (!RateLimiter::hit('admlogin|' . $ip, 10, 900) || ($mobile && !RateLimiter::hit('admlogin|' . $mobile, 8, 900))) {
            flash('error', 'تلاش‌های ناموفق زیاد شد. ۱۵ دقیقه بعد دوباره امتحان کنید.');
            redirect(url('admin/login'));
        }
        $u = $mobile ? DB::one('SELECT * FROM users WHERE mobile=?', [$mobile]) : null;
        // Same message and similar timing whether or not the account exists.
        $ok = $u && $u['password_hash'] && password_verify($pass, $u['password_hash']);
        if (!$u || !$u['password_hash']) password_verify($pass, '$2y$10$abcdefghijklmnopqrstuuJ8m3zF8c6vY0q1m7Y2v9ZB0o5Yx3KxO');
        if (!$ok || !in_array($u['role'], Auth::STAFF_ROLES, true) || $u['status'] !== 'active') {
            log_activity('admin.login_failed', $mobile ?: '-');
            flash('error', 'موبایل یا رمز عبور درست نیست.');
            redirect(url('admin/login'));
        }
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
            DB::update('users', ['password_hash' => password_hash($pass, PASSWORD_DEFAULT)], 'id=?', [$u['id']]);
            $u = DB::find('users', (int)$u['id']);
        }
        RateLimiter::clear('admlogin|' . $mobile);
        if (Settings::bool('admin_2fa') && Settings::get('sms_driver') !== 'log') {
            $code = (string)random_int(100000, 999999);
            $_SESSION['2fa_uid'] = (int)$u['id'];
            $_SESSION['2fa_hash'] = password_hash($code, PASSWORD_DEFAULT);
            $_SESSION['2fa_exp'] = time() + 180;
            $_SESSION['2fa_tries'] = 0;
            Sms::template($u['mobile'], 'staff_2fa', ['code' => $code]);
            redirect(url('admin/login'));
        }
        $this->finish($u);
    }

    public function verify2fa(): void
    {
        $uid = (int)($_SESSION['2fa_uid'] ?? 0);
        if (!$uid || ($_SESSION['2fa_exp'] ?? 0) < time() || ($_SESSION['2fa_tries'] ?? 0) >= 5) {
            unset($_SESSION['2fa_uid'], $_SESSION['2fa_hash'], $_SESSION['2fa_exp']);
            flash('error', 'کد منقضی شد. دوباره وارد شوید.');
            redirect(url('admin/login'));
        }
        $_SESSION['2fa_tries'] = ($_SESSION['2fa_tries'] ?? 0) + 1;
        $code = preg_replace('/\D/', '', en_digits((string)input('code')));
        if (!password_verify($code, (string)$_SESSION['2fa_hash'])) {
            flash('error', 'کد درست نیست.');
            redirect(url('admin/login'));
        }
        unset($_SESSION['2fa_uid'], $_SESSION['2fa_hash'], $_SESSION['2fa_exp'], $_SESSION['2fa_tries']);
        $this->finish(DB::find('users', $uid));
    }

    private function finish(array $u): never
    {
        Auth::login($u);
        log_activity('admin.login', $u['mobile']);
        $to = $_SESSION['intended_admin'] ?? url('admin');
        unset($_SESSION['intended_admin']);
        if (!is_string($to) || !str_starts_with($to, base_path_url() . '/admin')) $to = url('admin');
        redirect($to);
    }

    public function logout(): void
    {
        log_activity('admin.logout');
        Auth::logout();
        redirect(url('admin/login'));
    }
}
