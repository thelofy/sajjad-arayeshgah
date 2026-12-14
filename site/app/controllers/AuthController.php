<?php
declare(strict_types=1);

/** Customer sign-in with a one-time SMS code. Works as a page and as JSON (inline in the booking wizard). */
final class AuthController
{
    private const CODE_TTL = 120;      // seconds
    private const MAX_ATTEMPTS = 5;

    public function login(): void
    {
        if (Auth::check()) redirect(url(Auth::isStaff() ? 'admin' : 'account'));
        if ($r = input('ref')) $_SESSION['ref_code'] = mb_substr(preg_replace('/[^A-Z0-9]/', '', strtoupper((string)$r)), 0, 12);
        View::render('auth/login', ['pageTitle' => 'ورود', 'noindex' => true, 'hideBar' => true]);
    }

    public function send(): void
    {
        $mobile = normalize_mobile((string)input('mobile'));
        if (!$mobile) $this->fail('شماره موبایل معتبر نیست (مثل ۰۹۱۲۱۲۳۴۵۶۷).');
        // Limits: 1 code per 60s per number, 5 per hour per number, 20 per hour per IP.
        if (RateLimiter::tooMany('otp1|' . $mobile, 1)) $this->fail('کد قبلی هنوز معتبر است. یک دقیقه صبر کنید.', 429);
        if (!RateLimiter::hit('otph|' . $mobile, 5, 3600) || !RateLimiter::hit('otpip|' . client_ip(), 20, 3600)) {
            $this->fail('تعداد درخواست کد زیاد است. کمی بعد دوباره امتحان کنید.', 429);
        }
        RateLimiter::hit('otp1|' . $mobile, 1, 60);
        $user = DB::one('SELECT status FROM users WHERE mobile=?', [$mobile]);
        if ($user && $user['status'] !== 'active') $this->fail('این حساب غیرفعال است. با سالن تماس بگیرید.', 403);
        $code = (string)random_int(10000, 99999);
        DB::run('UPDATE otp_codes SET used=1 WHERE mobile=? AND used=0', [$mobile]);
        DB::insert('otp_codes', [
            'mobile' => $mobile, 'code_hash' => password_hash($code, PASSWORD_DEFAULT), 'ip' => client_ip(),
            'expires_at' => date('Y-m-d H:i:s', time() + self::CODE_TTL), 'created_at' => now(),
        ]);
        $sent = Sms::template($mobile, 'otp', ['code' => $code]);
        $_SESSION['otp_mobile'] = $mobile;
        $res = ['ok' => true, 'message' => 'کد ۵ رقمی به ' . mask_mobile($mobile) . ' پیامک شد.', 'ttl' => self::CODE_TTL, 'is_new' => !$user];
        // Local testing without an SMS panel: show the code only in debug mode with the log driver.
        if (config('app.debug') && Settings::get('sms_driver') === 'log') $res['debug_code'] = $code;
        if (!$sent && Settings::get('sms_driver') !== 'log') $res['message'] = 'ارسال پیامک با خطا روبه‌رو شد؛ چند لحظه بعد دوباره امتحان کنید.';
        if (wants_json()) json_out($res);
        flash('ok', $res['message']);
        redirect(url('login', ['step' => 'code']));
    }

    public function verify(): void
    {
        $mobile = normalize_mobile((string)(input('mobile') ?: ($_SESSION['otp_mobile'] ?? '')));
        $code = preg_replace('/\D/', '', en_digits((string)input('code')));
        if (!$mobile || strlen($code) !== 5) $this->fail('کد را کامل وارد کنید.');
        if (!RateLimiter::hit('otpv|' . $mobile, 10, 900)) $this->fail('تلاش‌های ناموفق زیاد شد. ۱۵ دقیقه بعد دوباره امتحان کنید.', 429);
        $row = DB::one('SELECT * FROM otp_codes WHERE mobile=? AND used=0 ORDER BY id DESC LIMIT 1', [$mobile]);
        if (!$row || $row['expires_at'] < now()) $this->fail('کد منقضی شده است. کد جدید بگیرید.');
        if ((int)$row['attempts'] >= self::MAX_ATTEMPTS) {
            DB::update('otp_codes', ['used' => 1], 'id=?', [$row['id']]);
            $this->fail('تعداد تلاش زیاد شد. کد جدید بگیرید.');
        }
        if (!password_verify($code, $row['code_hash'])) {
            DB::run('UPDATE otp_codes SET attempts=attempts+1 WHERE id=?', [$row['id']]);
            $this->fail('کد وارد شده درست نیست.');
        }
        DB::update('otp_codes', ['used' => 1], 'id=?', [$row['id']]);
        RateLimiter::clear('otpv|' . $mobile);
        $name = mb_substr(trim((string)input('name', '')), 0, 100) ?: null;
        $user = Auth::findOrCreateCustomer($mobile, $name);
        if ($user['status'] !== 'active') $this->fail('این حساب غیرفعال است.', 403);
        // Referral (first sign-up only)
        if (!$user['referred_by'] && !empty($_SESSION['ref_code']) && (int)$user['visits_count'] === 0 && strtotime($user['created_at']) > time() - 600) {
            $ref = DB::val('SELECT id FROM users WHERE referral_code=? AND id<>?', [$_SESSION['ref_code'], $user['id']]);
            if ($ref) DB::update('users', ['referred_by' => $ref], 'id=?', [$user['id']]);
        }
        unset($_SESSION['otp_mobile']);
        if (in_array($user['role'], Auth::STAFF_ROLES, true)) {
            // Staff accounts must use the password login.
            $this->fail('برای حساب کارکنان از صفحه ورود مدیریت استفاده کنید.', 403);
        }
        Auth::login($user, true);
        $user = DB::find('users', (int)$user['id']);
        $to = $_SESSION['intended'] ?? url('account');
        unset($_SESSION['intended']);
        if (!is_string($to) || !str_starts_with($to, '/') || str_starts_with($to, '//')) $to = url('account');
        if (wants_json()) {
            json_out(['ok' => true, 'redirect' => $to, 'csrf' => Csrf::token(), 'user' => [
                'name' => $user['name'], 'mobile' => $user['mobile'], 'wallet' => (int)$user['wallet_balance'],
                'wallet_label' => money($user['wallet_balance']), 'trusted' => (int)$user['trusted'] === 1,
                'needs_name' => !$user['name'],
            ]]);
        }
        redirect($to);
    }

    public function logout(): void
    {
        Auth::logout();
        redirect(url('/'));
    }

    private function fail(string $msg, int $code = 422): never
    {
        if (wants_json()) json_out(['ok' => false, 'error' => $msg], $code);
        flash('error', $msg);
        redirect(url('login', isset($_SESSION['otp_mobile']) ? ['step' => 'code'] : []));
    }
}
