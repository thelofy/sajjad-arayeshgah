<?php
declare(strict_types=1);

function config(string $path, $default = null)
{
    $v = $GLOBALS['config'] ?? [];
    foreach (explode('.', $path) as $k) {
        if (!is_array($v) || !array_key_exists($k, $v)) return $default;
        $v = $v[$k];
    }
    return $v;
}

function e($s): string
{
    return htmlspecialchars((string)($s ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_path_url(): string
{
    static $base = null;
    if ($base === null) {
        $u = rtrim((string)config('app.url', ''), '/');
        $base = $u !== '' ? (string)parse_url($u, PHP_URL_PATH) : '';
        $base = rtrim($base, '/');
    }
    return $base;
}

/** Relative URL inside the app (works in sub-folders). */
function url(string $path = '', array $query = []): string
{
    $u = base_path_url() . '/' . ltrim($path, '/');
    if ($query) $u .= '?' . http_build_query($query);
    return $u === '' ? '/' : $u;
}

/** Absolute URL (for SMS, payment callbacks). */
function abs_url(string $path = '', array $query = []): string
{
    $root = rtrim((string)config('app.url', ''), '/');
    $p = '/' . ltrim($path, '/');
    $u = $root . $p;
    if ($query) $u .= '?' . http_build_query($query);
    return $u;
}

function asset(string $path): string
{
    $file = BASE_PATH . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? substr((string)filemtime($file), -6) : '1';
    return url('assets/' . ltrim($path, '/')) . '?v=' . $v;
}

function upload_url(?string $path, string $fallback = ''): string
{
    if (!$path) return $fallback;
    if (preg_match('~^https?://~', $path)) return $path;
    if (str_starts_with($path, 'assets/')) return url($path);
    return url('uploads/' . ltrim($path, '/'));
}

function redirect(string $to, int $code = 302): never
{
    if (!preg_match('~^https?://~', $to) && !str_starts_with($to, '/')) $to = url($to);
    header('Location: ' . $to, true, $code);
    exit;
}

function back(): never
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($ref && parse_url($ref, PHP_URL_HOST) === $host) redirect($ref);
    redirect(url('/'));
}

function flash(string $type, string $msg): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'msg' => $msg];
}

function flashes(): array
{
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

function old(string $key, $default = '')
{
    return $_SESSION['_old'][$key] ?? $default;
}

function keep_old(array $data): void
{
    unset($data['_token'], $data['password']);
    $_SESSION['_old'] = $data;
}

function clear_old(): void
{
    unset($_SESSION['_old']);
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function setting(string $key, $default = null)
{
    return Settings::get($key, $default);
}

function auth(): ?array
{
    return Auth::user();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

function fa_digits($s): string
{
    return strtr((string)$s, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);
}

function en_digits($s): string
{
    return strtr((string)$s, [
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ]);
}

/** 120000 -> "۱۲۰٬۰۰۰ تومان" */
function money($amount, bool $unit = true): string
{
    $s = fa_digits(number_format((int)$amount, 0, '.', '٬'));
    return $unit ? $s . ' تومان' : $s;
}

function normalize_mobile(?string $m): ?string
{
    $m = preg_replace('/\D+/', '', en_digits((string)$m));
    if (str_starts_with($m, '0098')) $m = '0' . substr($m, 4);
    elseif (str_starts_with($m, '98') && strlen($m) === 12) $m = '0' . substr($m, 2);
    elseif (strlen($m) === 10 && $m[0] === '9') $m = '0' . $m;
    return preg_match('/^09\d{9}$/', $m) ? $m : null;
}

function mask_mobile(string $m): string
{
    return fa_digits(substr($m, 0, 4) . '***' . substr($m, -4));
}

/**
 * Visitor IP for rate limits and logs. Behind a CDN (ArvanCloud, Cloudflare) every visitor arrives from the
 * CDN's addresses, so app.proxy_header (e.g. 'AR-Real-IP', 'CF-Connecting-IP', 'X-Forwarded-For') can name
 * the header that carries the real IP. Set it only when the site really sits behind that CDN.
 */
function client_ip(): string
{
    static $ip = null;
    if ($ip !== null) return $ip;
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    $h = (string)(config('app.proxy_header') ?? '');
    if ($h !== '') {
        $raw = (string)($_SERVER['HTTP_' . strtoupper(str_replace('-', '_', $h))] ?? '');
        $first = trim(explode(',', $raw)[0]);
        if (filter_var($first, FILTER_VALIDATE_IP)) $ip = $first;
    }
    return $ip = substr($ip, 0, 45);
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function input(string $key, $default = null)
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    // Scalar reader: a tampered field[]=… must not reach string code (array fields are read from $_POST directly).
    if (is_array($v) && !is_array($default)) return $default;
    if (is_string($v)) $v = trim($v);
    return $v;
}

function input_int(string $key, int $default = 0): int
{
    $v = input($key);
    if ($v === null || $v === '') return $default;
    return (int)en_digits((string)$v);
}

function json_out($data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function wants_json(): bool
{
    return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
        || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
}

function abort(int $code = 404, string $msg = ''): never
{
    http_response_code($code);
    if (wants_json()) json_out(['ok' => false, 'error' => $msg ?: 'error'], $code);
    View::error($code, $msg);
    exit;
}

function random_code(int $len = 8, string $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'): string
{
    $s = '';
    $max = strlen($alphabet) - 1;
    for ($i = 0; $i < $len; $i++) $s .= $alphabet[random_int(0, $max)];
    return $s;
}

function slugify(string $s): string
{
    $s = trim(mb_strtolower($s));
    $s = preg_replace('/[^\p{L}\p{N}]+/u', '-', $s);
    $s = trim((string)$s, '-');
    return $s !== '' ? mb_substr($s, 0, 150) : bin2hex(random_bytes(4));
}

function minutes_label(int $min): string
{
    if ($min < 60) return fa_digits($min) . ' دقیقه';
    $h = intdiv($min, 60);
    $m = $min % 60;
    return fa_digits($h) . ' ساعت' . ($m ? ' و ' . fa_digits($m) . ' دقیقه' : '');
}

function jdate(?string $datetime, string $format = 'Y/m/d'): string
{
    if (!$datetime) return '';
    return Jalali::format($datetime, $format);
}

function status_label(string $status): string
{
    return [
        'pending' => 'در انتظار تایید',
        'awaiting_payment' => 'در انتظار پرداخت',
        'confirmed' => 'تایید شده',
        'completed' => 'انجام شده',
        'cancelled' => 'لغو شده',
        'no_show' => 'عدم مراجعه',
        'expired' => 'منقضی',
        'paid' => 'پرداخت شده',
        'processing' => 'در حال آماده‌سازی',
        'shipped' => 'ارسال شده',
        'ready_pickup' => 'آماده تحویل در سالن',
        'delivered' => 'تحویل شده',
        'refunded' => 'بازپرداخت شده',
        'active' => 'فعال',
        'used' => 'استفاده شده',
        'void' => 'باطل',
        'init' => 'شروع شده',
        'failed' => 'ناموفق',
        'waiting' => 'در صف',
        'offered' => 'پیشنهاد شده',
        'booked' => 'رزرو شد',
        'approved' => 'تایید شده',
        'rejected' => 'رد شده',
    ][$status] ?? $status;
}

function status_tone(string $status): string
{
    return match ($status) {
        'confirmed', 'completed', 'paid', 'delivered', 'active', 'approved', 'booked' => 'ok',
        'pending', 'awaiting_payment', 'processing', 'shipped', 'ready_pickup', 'waiting', 'offered', 'init' => 'wait',
        'cancelled', 'no_show', 'expired', 'failed', 'refunded', 'void', 'rejected' => 'bad',
        default => 'muted',
    };
}

function send_security_headers(): void
{
    if (headers_sent()) return;
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob: https://trustseal.enamad.ir; style-src 'self' 'unsafe-inline'; script-src 'self'; font-src 'self'; connect-src 'self'; frame-ancestors 'self'; form-action 'self' https://*.zarinpal.com; base-uri 'self'; object-src 'none'");
    if (is_https()) header('Strict-Transport-Security: max-age=31536000');
    header_remove('X-Powered-By');
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443);
}

function log_activity(string $action, string $details = ''): void
{
    try {
        DB::insert('activity_logs', [
            'user_id' => Auth::id(),
            'action' => $action,
            'details' => mb_substr($details, 0, 500),
            'ip' => client_ip(),
            'created_at' => now(),
        ]);
    } catch (Throwable $e) {
        Logger::error('activity log failed: ' . $e->getMessage());
    }
}

function paginate(string $countSql, array $params, int $perPage = 20): array
{
    $total = (int)DB::val($countSql, $params);
    $page = max(1, input_int('page', 1));
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min($page, $pages);
    return ['total' => $total, 'page' => $page, 'pages' => $pages, 'per' => $perPage, 'offset' => ($page - 1) * $perPage];
}

function page_links(array $p): string
{
    if ($p['pages'] <= 1) return '';
    $q = $_GET;
    $h = '<nav class="pager" aria-label="صفحه‌ها">';
    for ($i = 1; $i <= $p['pages']; $i++) {
        if ($p['pages'] > 9 && abs($i - $p['page']) > 2 && $i !== 1 && $i !== $p['pages']) {
            if ($i === 2 || $i === $p['pages'] - 1) $h .= '<span class="pager-gap">…</span>';
            continue;
        }
        $q['page'] = $i;
        $cur = $i === $p['page'] ? ' aria-current="page"' : '';
        $h .= '<a href="?' . e(http_build_query($q)) . '"' . $cur . '>' . fa_digits($i) . '</a>';
    }
    return $h . '</nav>';
}

function weekday_name(int $w): string
{
    return ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه'][$w] ?? '';
}

/** PHP date('w') (0=Sunday) -> Iranian weekday (0=Saturday). */
function iran_weekday(string $date): int
{
    return ((int)date('w', strtotime($date)) + 1) % 7;
}

function selected($a, $b): string
{
    return (string)$a === (string)$b ? ' selected' : '';
}

function checked($cond): string
{
    return $cond ? ' checked' : '';
}

function str_limit(?string $s, int $n): string
{
    $s = (string)$s;
    return mb_strlen($s) > $n ? mb_substr($s, 0, $n - 1) . '…' : $s;
}

function cart(): Cart
{
    static $c = null;
    return $c ??= new Cart();
}

/** Inline SVG icons (stroke, currentColor). */
function icon(string $name, string $class = ''): string
{
    static $p = [
        'cart' => '<path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.5L21 8H6.2"/><circle cx="10" cy="20" r="1.3"/><circle cx="17" cy="20" r="1.3"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>',
        'menu' => '<path d="M4 8h16M4 16h16"/>',
        'close' => '<path d="M6 6l12 12M18 6 6 18"/>',
        'arrow' => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
        'arrow-r' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'pin' => '<path d="M12 21s7-6.1 7-11.5A7 7 0 0 0 5 9.5C5 14.9 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'phone' => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="1"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'check' => '<path d="M5 12.5l4.5 4.5L19 7"/>',
        'star' => '<path d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8L3.5 9.7l5.9-.8z"/>',
        'wallet' => '<rect x="3" y="6" width="18" height="14" rx="1.5"/><path d="M3 10h18M16 15h2"/>',
        'scissors' => '<circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M8.6 7.6 20 18M8.6 16.4 20 6"/>',
        'gift' => '<rect x="3" y="8" width="18" height="13" rx="1"/><path d="M12 8v13M3 12h18M12 8c-2-4-6-4-6-1.5S10 8 12 8zm0 0c2-4 6-4 6-1.5S14 8 12 8z"/>',
        'insta' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".8"/>',
        'send' => '<path d="M21 3 3 10.5l7 2.5 2.5 7z"/><path d="M10 13l5-5"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
        'logout' => '<path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'minus' => '<path d="M5 12h14"/>',
        'trash' => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>',
        'edit' => '<path d="M4 20h4L19 9l-4-4L4 16z"/>',
        'home' => '<path d="M4 11 12 4l8 7v9h-5v-6H9v6H4z"/>',
        'chart' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'box' => '<path d="M3 7l9-4 9 4v10l-9 4-9-4z"/><path d="M3 7l9 4 9-4M12 11v10"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c1-3.5 3.5-5 6.5-5s5.5 1.5 6.5 5"/><circle cx="17" cy="9" r="2.5"/><path d="M16 14.2c2.6.1 4.4 1.6 5.5 4.8"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
        'sms' => '<path d="M4 5h16v11H9l-5 4z"/><path d="M8 10h8M8 13h5"/>',
        'tag' => '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.3"/>',
        'image' => '<rect x="3" y="4" width="18" height="16" rx="1"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-9 9"/>',
        'list' => '<path d="M8 6h13M8 12h13M8 18h13M3.5 6h.01M3.5 12h.01M3.5 18h.01"/>',
        'leaf' => '<path d="M5 19c0-8 5-14 15-14 0 10-6 15-14 15"/><path d="M5 19 13 11"/>',
        'qr' => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3zM18 18h3v3h-3zM14 20h2M20 14v2"/>',
        'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'download' => '<path d="M12 4v11M7 10l5 5 5-5M4 20h16"/>',
        'bolt' => '<path d="M13 3 5 14h6l-1 7 8-11h-6z"/>',
        'refresh' => '<path d="M20 11a8 8 0 1 0-2.3 5.7M20 5v6h-6"/>',
    ];
    $d = $p[$name] ?? '';
    return '<svg class="ic ' . e($class) . '" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}

/** The brand mark (dealt "leaf"), drawn as a razor-edge leaf. */
function brand_mark(): string
{
    return '<svg class="mark" viewBox="0 0 32 32" aria-hidden="true"><path d="M6 26C6 14 13 6 27 5c0 13-7 21-19 21" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/><path d="M6 26 18 14" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>';
}

function today_hours(): array
{
    // Salon-wide hours derived from staff schedules: [weekday => [open, close]]
    static $h = null;
    if ($h !== null) return $h;
    $h = [];
    try {
        foreach (DB::all("SELECT h.weekday, MIN(h.start_time) o, MAX(h.end_time) c FROM staff_hours h JOIN staff s ON s.id=h.staff_id AND s.active=1 WHERE h.kind='work' GROUP BY h.weekday") as $r) {
            $h[(int)$r['weekday']] = [substr($r['o'], 0, 5), substr($r['c'], 0, 5)];
        }
    } catch (Throwable $e) {}
    return $h;
}

/** Small RTL arrow used in buttons and links. */
function arr(): string
{
    return '<svg class="arr" viewBox="0 0 12 12" aria-hidden="true"><path d="M11 6H2M5.5 2.5 2 6l3.5 3.5" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>';
}

/** Admin-written rich text: keep a few tags, drop every attribute except safe link targets. */
function safe_html(string $html): string
{
    $html = strip_tags($html, '<h2><h3><p><ul><ol><li><strong><b><em><br><a><blockquote>');
    return (string)preg_replace_callback('~<(/?)([a-z0-9]+)([^>]*)>~i', function ($m) {
        $tag = strtolower($m[2]);
        if ($m[1] === '/' ) return "</$tag>";
        if ($tag === 'a' && preg_match('~href\s*=\s*["\']?((?:https?://|/|tel:|mailto:)[^"\'\s>]*)~i', $m[3], $h)) {
            return '<a href="' . e($h[1]) . '" rel="noopener">';
        }
        return "<$tag>";
    }, $html);
}

/** <option> list of days (value Y-m-d, label in Jalali) for admin date pickers. */
function day_options(string $selected, int $ahead = 60, int $back = 0): string
{
    $today = date('Y-m-d');
    $days = [];
    for ($i = -$back; $i <= $ahead; $i++) $days[] = date('Y-m-d', strtotime("$today $i days"));
    if ($selected && !in_array($selected, $days, true)) { $days[] = $selected; sort($days); }
    $out = '';
    foreach ($days as $d) {
        $label = Jalali::format($d, 'l j F') . ($d === $today ? ' (امروز)' : ($d === date('Y-m-d', strtotime('+1 day')) ? ' (فردا)' : ''));
        $out .= '<option value="' . $d . '"' . ($d === $selected ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    return $out;
}

/** Accepts Gregorian Y-m-d or Jalali Y/m/d (any digits); returns Y-m-d or null. */
function any_date(?string $s): ?string
{
    $s = en_digits(trim((string)$s));
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) && (int)$m[1] > 1900 && checkdate((int)$m[2], (int)$m[3], (int)$m[1])) return $s;
    return $s !== '' ? Jalali::parse($s) : null;
}

/** Join the non-empty parts with a separator (multibyte-safe; trim() with "،" or "·" corrupts Persian text). */
function join_parts(array $parts, string $sep = '، '): string
{
    return implode($sep, array_filter(array_map(fn($p) => trim((string)$p), $parts), fn($p) => $p !== ''));
}
