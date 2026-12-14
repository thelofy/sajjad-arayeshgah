<?php
declare(strict_types=1);

/** Key/value settings stored in the `settings` table, cached per request and on disk. */
final class Settings
{
    private static ?array $cache = null;

    public static function defaults(): array
    {
        return [
            'site_name' => 'استودیو آراستگی',
            'site_tagline' => 'آرایشگاه مردانه',
            'site_description' => 'اصلاح مو و ریش، فید، اصلاح داماد و محصولات مراقبت از مو. نوبت آنلاین در کمتر از یک دقیقه.',
            'logo' => '',
            'phone' => '',
            'whatsapp' => '',
            'instagram' => '',
            'telegram' => '',
            'city' => 'تهران',
            'district' => '',
            'address' => '',
            'map_url' => '',
            'hours_text' => 'شنبه تا پنجشنبه ۱۰ تا ۲۱',
            'theme_hero_title' => 'اصلاح مردانه، دقیق و بی‌عجله',
            'theme_hero_text' => 'فید، قیچی کلاسیک، اصلاح ریش و پاکسازی پوست. نوبتت را آنلاین بگیر و سر ساعت بنشین روی صندلی.',
            'hero_image' => 'assets/img/hero.jpg',
            // booking
            'booking_enabled' => '1',
            'booking_days_ahead' => '21',
            'booking_min_notice_min' => '60',
            'slot_step_min' => '15',
            'auto_confirm' => '1',
            'cancel_window_hours' => '3',
            'reschedule_window_hours' => '3',
            'hold_minutes' => '12',
            'max_group_size' => '4',
            // deposit
            'deposit_enabled' => '0',
            'deposit_mode' => 'percent', // percent | fixed
            'deposit_value' => '30',
            'deposit_min_total' => '0',
            'trusted_after_visits' => '3',
            'trusted_skip_deposit' => '1',
            'deposit_refund_on_cancel' => 'wallet', // wallet | none
            'no_show_block_after' => '3',
            // loyalty
            'cashback_enabled' => '1',
            'cashback_pct' => '5',
            'points_per_1000' => '1',
            'referral_bonus' => '50000',
            'cycle_reminder_enabled' => '1',
            'birthday_sms_enabled' => '1',
            'birthday_discount_pct' => '15',
            'prescription_discount_pct' => '10',
            'prescription_delay_min' => '60',
            'review_request_enabled' => '1',
            // shop
            'shop_enabled' => '1',
            'shipping_post' => '60000',
            'shipping_courier' => '90000',
            'free_shipping_over' => '1500000',
            'courier_cities' => 'تهران',
            'low_stock_threshold' => '3',
            // payment
            'zarinpal_merchant' => '',
            'zarinpal_sandbox' => '0',
            // sms
            'sms_driver' => 'log', // log, kavenegar, ippanel, melipayamak, smsir
            'sms_sender' => '',
            'sms_api_key' => '',
            'sms_username' => '',
            'sms_password' => '',
            'sms_admin_mobile' => '',
            'sms_notify_admin_new_booking' => '1',
            // security
            'admin_2fa' => '0',
            'maintenance' => '0',
            // seo
            'meta_keywords' => 'آرایشگاه مردانه, نوبت آنلاین آرایشگاه, اصلاح مو, فید',
            'google_verify' => '',
            'enamad_code' => '',
            'cron_last_run' => '',
        ];
    }

    public static function all(): array
    {
        if (self::$cache !== null) return self::$cache;
        // JSON, not a PHP include: OPcache on shared hosts can keep serving a stale PHP file.
        $cacheFile = STORAGE_PATH . '/cache/settings.json';
        if (is_file($cacheFile)) {
            $data = json_decode((string)@file_get_contents($cacheFile), true);
            if (is_array($data)) return self::$cache = array_merge(self::defaults(), $data);
        }
        $rows = [];
        try {
            foreach (DB::all('SELECT `key`,`value` FROM settings') as $r) $rows[$r['key']] = $r['value'];
            // Write to a temp file and rename: readers never see a half-written file.
            $tmp = $cacheFile . '.' . bin2hex(random_bytes(4));
            if (@file_put_contents($tmp, json_encode($rows, JSON_UNESCAPED_UNICODE)) !== false) @rename($tmp, $cacheFile);
        } catch (Throwable $e) {
            Logger::error('settings load: ' . $e->getMessage());
        }
        return self::$cache = array_merge(self::defaults(), $rows);
    }

    public static function get(string $key, $default = null)
    {
        $all = self::all();
        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function int(string $key, int $default = 0): int
    {
        return (int)self::get($key, $default);
    }

    public static function bool(string $key): bool
    {
        return (string)self::get($key, '0') === '1';
    }

    public static function set(string $key, $value): void
    {
        DB::run('INSERT INTO settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)', [$key, (string)$value]);
        self::flush();
    }

    public static function setMany(array $pairs): void
    {
        DB::tx(function () use ($pairs) {
            foreach ($pairs as $k => $v) {
                DB::run('INSERT INTO settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)', [$k, (string)$v]);
            }
        });
        self::flush();
    }

    public static function flush(): void
    {
        self::$cache = null;
        @unlink(STORAGE_PATH . '/cache/settings.json');
        @unlink(STORAGE_PATH . '/cache/settings.php'); // older cache format
    }
}
