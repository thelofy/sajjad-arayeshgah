<?php
declare(strict_types=1);

/**
 * Authentication.
 * Customers sign in with mobile + one-time SMS code.
 * Staff (barber, reception, manager, admin) sign in with mobile + password (+ optional SMS 2FA).
 */
final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    public const STAFF_ROLES = ['barber', 'reception', 'manager', 'admin'];

    /** Permission map per role. */
    public const PERMS = [
        'admin' => ['*'],
        'manager' => ['dashboard', 'bookings', 'calendar', 'customers', 'services', 'staff', 'shop', 'orders', 'coupons', 'reviews', 'gallery', 'reports', 'sms', 'payments', 'settings', 'content', 'memberships', 'giftcards', 'waitlist'],
        'reception' => ['dashboard', 'bookings', 'calendar', 'customers', 'orders', 'waitlist', 'reviews'],
        'barber' => ['dashboard', 'calendar', 'mybookings'],
    ];

    public static function user(): ?array
    {
        if (self::$loaded) return self::$user;
        self::$loaded = true;
        $id = (int)($_SESSION['uid'] ?? 0);
        if (!$id) $id = self::fromRememberCookie();
        if ($id) {
            $u = DB::find('users', $id);
            if ($u && $u['status'] === 'active' && (int)($_SESSION['uver'] ?? 0) === self::version($u)) {
                // Staff sessions expire after 8 hours idle.
                if (in_array($u['role'], self::STAFF_ROLES, true) && !empty($_SESSION['staff_seen']) && time() - (int)$_SESSION['staff_seen'] > 8 * 3600) {
                    self::logout();
                    return null;
                }
                if (in_array($u['role'], self::STAFF_ROLES, true)) $_SESSION['staff_seen'] = time();
                self::$user = $u;
            } else {
                unset($_SESSION['uid'], $_SESSION['uver']);
            }
        }
        return self::$user;
    }

    /** Session version changes when password or role changes, killing old sessions. */
    private static function version(array $u): int
    {
        return crc32($u['role'] . '|' . ($u['password_hash'] ?? '') . '|' . $u['status']);
    }

    public static function id(): ?int
    {
        $u = self::user();
        return $u ? (int)$u['id'] : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isStaff(): bool
    {
        $u = self::user();
        return $u && in_array($u['role'], self::STAFF_ROLES, true);
    }

    public static function can(string $perm): bool
    {
        $u = self::user();
        if (!$u) return false;
        $p = self::PERMS[$u['role']] ?? [];
        return in_array('*', $p, true) || in_array($perm, $p, true);
    }

    public static function login(array $user, bool $remember = false): void
    {
        Session::regenerate();
        $_SESSION['uid'] = (int)$user['id'];
        $_SESSION['uver'] = self::version($user);
        if (in_array($user['role'], self::STAFF_ROLES, true)) $_SESSION['staff_seen'] = time();
        DB::update('users', ['last_login_at' => now()], 'id=?', [(int)$user['id']]);
        self::$user = $user;
        self::$loaded = true;
        if ($remember && !in_array($user['role'], self::STAFF_ROLES, true)) self::setRememberCookie((int)$user['id']);
    }

    public static function logout(): void
    {
        self::clearRememberCookie();
        Session::destroy();
        self::$user = null;
    }

    // ---- remember-me (customers only), signed cookie: id|expires|hmac ----
    private static function sign(string $payload): string
    {
        return hash_hmac('sha256', $payload, (string)config('app.key'));
    }

    private static function setRememberCookie(int $id): void
    {
        $exp = time() + 30 * 86400;
        $u = DB::find('users', $id);
        $payload = $id . '|' . $exp . '|' . self::version($u);
        $val = base64_encode($payload . '|' . self::sign($payload));
        setcookie('BSREM', $val, [
            'expires' => $exp, 'path' => (base_path_url() ?: '') . '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax',
        ]);
    }

    private static function clearRememberCookie(): void
    {
        if (isset($_COOKIE['BSREM'])) {
            setcookie('BSREM', '', ['expires' => time() - 3600, 'path' => (base_path_url() ?: '') . '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax']);
        }
    }

    private static function fromRememberCookie(): int
    {
        $raw = $_COOKIE['BSREM'] ?? '';
        if (!$raw) return 0;
        $parts = explode('|', (string)base64_decode($raw, true));
        if (count($parts) !== 4) return 0;
        [$id, $exp, $ver, $sig] = $parts;
        if ((int)$exp < time() || !hash_equals(self::sign("$id|$exp|$ver"), $sig)) return 0;
        $u = DB::find('users', (int)$id);
        if (!$u || $u['status'] !== 'active' || in_array($u['role'], self::STAFF_ROLES, true) || self::version($u) !== (int)$ver) return 0;
        Session::regenerate();
        $_SESSION['uid'] = (int)$u['id'];
        $_SESSION['uver'] = self::version($u);
        return (int)$u['id'];
    }

    // ---- guards ----
    public static function requireCustomer(): array
    {
        $u = self::user();
        if (!$u) {
            $_SESSION['intended'] = $_SERVER['REQUEST_URI'] ?? url('account');
            redirect(url('login'));
        }
        return $u;
    }

    public static function requireStaff(string $perm = 'dashboard'): array
    {
        $u = self::user();
        if (!$u || !in_array($u['role'], self::STAFF_ROLES, true)) {
            $_SESSION['intended_admin'] = $_SERVER['REQUEST_URI'] ?? url('admin');
            redirect(url('admin/login'));
        }
        if (!self::can($perm)) abort(403, 'دسترسی به این بخش برای نقش شما مجاز نیست.');
        return $u;
    }

    /** Find or create a customer by mobile. */
    public static function findOrCreateCustomer(string $mobile, ?string $name = null): array
    {
        $u = DB::one('SELECT * FROM users WHERE mobile=?', [$mobile]);
        if ($u) {
            if ($name && !$u['name']) {
                DB::update('users', ['name' => $name, 'updated_at' => now()], 'id=?', [$u['id']]);
                $u['name'] = $name;
            }
            return $u;
        }
        $id = DB::insert('users', [
            'mobile' => $mobile,
            'name' => $name,
            'role' => 'customer',
            'referral_code' => self::newReferralCode(),
            'created_at' => now(),
        ]);
        return DB::find('users', $id);
    }

    public static function newReferralCode(): string
    {
        do {
            $c = random_code(6);
        } while (DB::val('SELECT id FROM users WHERE referral_code=?', [$c]));
        return $c;
    }

    public static function staffRecord(): ?array
    {
        $u = self::user();
        if (!$u) return null;
        return DB::one('SELECT * FROM staff WHERE user_id=?', [$u['id']]);
    }
}
