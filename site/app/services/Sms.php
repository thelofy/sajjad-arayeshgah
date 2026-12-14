<?php
declare(strict_types=1);

require_once __DIR__ . '/sms/SmsDrivers.php';

/**
 * Sends SMS through the driver chosen in settings, using editable templates (sms_templates).
 * Templates use {placeholders}. If a template has a pattern code, the provider pattern is used
 * (required by Iranian operators for service lines, e.g. OTP).
 */
final class Sms
{
    public const DRIVERS = [
        'log' => 'حالت آزمایشی (فقط ثبت در لاگ)',
        'kavenegar' => 'کاوه‌نگار',
        'ippanel' => 'آی‌پی‌پنل / فراز اس‌ام‌اس',
        'melipayamak' => 'ملی پیامک',
        'smsir' => 'SMS.ir',
    ];

    /** Marketing templates are skipped for users who opted out. */
    private const MARKETING = ['cycle_reminder', 'birthday', 'prescription', 'waitlist_offer_marketing'];

    public static function driver(): SmsDriver
    {
        $s = Settings::all();
        return match ($s['sms_driver'] ?? 'log') {
            'kavenegar' => new KavenegarDriver((string)$s['sms_api_key'], (string)$s['sms_sender']),
            'ippanel' => new IppanelDriver((string)$s['sms_api_key'], (string)$s['sms_sender']),
            'melipayamak' => new MelipayamakDriver((string)$s['sms_username'], (string)$s['sms_password'], (string)$s['sms_sender']),
            'smsir' => new SmsirDriver((string)$s['sms_api_key'], (string)$s['sms_sender']),
            default => new LogSmsDriver(),
        };
    }

    public static function render(string $body, array $vars): string
    {
        $vars['site'] = $vars['site'] ?? Settings::get('site_name');
        $rep = [];
        foreach ($vars as $k => $v) $rep['{' . $k . '}'] = (string)$v;
        return strtr($body, $rep);
    }

    /** Send a templated message. Returns true on success. */
    public static function template(string $mobile, string $key, array $vars = []): bool
    {
        if (!normalize_mobile($mobile)) return false; // e.g. the walk-in placeholder 00000000000
        $tpl = DB::one('SELECT * FROM sms_templates WHERE `key`=?', [$key]);
        if (!$tpl || !(int)$tpl['active']) return false;
        if (in_array($key, self::MARKETING, true)) {
            $optIn = DB::val('SELECT sms_opt_in FROM users WHERE mobile=?', [$mobile]);
            if ($optIn !== null && !(int)$optIn) return false;
        }
        $text = self::render($tpl['body'], $vars);
        $driver = self::driver();
        try {
            if (!empty($tpl['pattern_code']) && Settings::get('sms_driver') !== 'log') {
                // Pattern variables: the placeholders that appear in the body, in order.
                preg_match_all('/\{(\w+)\}/', $tpl['body'], $m);
                $pv = [];
                foreach (array_unique($m[1]) as $name) if ($name !== 'site') $pv[$name] = $vars[$name] ?? '';
                $r = $driver->sendPattern($mobile, $tpl['pattern_code'], $pv);
            } else {
                $r = $driver->send($mobile, $text);
            }
        } catch (Throwable $e) {
            $r = ['ok' => false, 'response' => $e->getMessage()];
        }
        self::log($mobile, $key, $text, $r);
        return $r['ok'];
    }

    /** Free-text message (admin manual send). */
    public static function raw(string $mobile, string $text): bool
    {
        if (!normalize_mobile($mobile)) return false;
        try {
            $r = self::driver()->send($mobile, $text);
        } catch (Throwable $e) {
            $r = ['ok' => false, 'response' => $e->getMessage()];
        }
        self::log($mobile, null, $text, $r);
        return $r['ok'];
    }

    private static function log(string $mobile, ?string $key, string $text, array $r): void
    {
        try {
            DB::insert('sms_logs', [
                'mobile' => $mobile,
                'template' => $key,
                // Login codes (customer OTP, staff 2FA) are never stored readable, in Latin or Persian digits.
                'body' => in_array($key, ['otp', 'staff_2fa'], true) ? preg_replace('/[0-9۰-۹]{4,6}/u', '****', $text) : $text,
                'provider' => (string)Settings::get('sms_driver', 'log'),
                'status' => $r['ok'] ? 'sent' : 'failed',
                'response' => mb_substr((string)$r['response'], 0, 500),
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            Logger::error('sms log: ' . $e->getMessage());
        }
    }

    public static function notifyAdmin(string $key, array $vars): void
    {
        $m = normalize_mobile((string)Settings::get('sms_admin_mobile'));
        if ($m) self::template($m, $key, $vars);
    }

    /** Default templates (installed with the app, editable in admin). */
    public static function defaultTemplates(): array
    {
        return [
            ['otp', 'کد ورود', "کد ورود شما به {site}: {code}\nاین کد را به کسی ندهید."],
            ['booking_confirmed', 'تایید نوبت', "{name} عزیز، نوبتت ثبت شد.\n{date} ساعت {time} با {barber}\nکد نوبت: {code}\n{site}"],
            ['booking_pending', 'نوبت در انتظار تایید', "{name} عزیز، درخواست نوبتت برای {date} ساعت {time} ثبت شد و پس از تایید خبرت می‌کنیم.\n{site}"],
            ['booking_cancelled', 'لغو نوبت', "{name} عزیز، نوبت {date} ساعت {time} لغو شد.\n{site}"],
            ['booking_rescheduled', 'جابه‌جایی نوبت', "{name} عزیز، نوبتت به {date} ساعت {time} با {barber} منتقل شد.\n{site}"],
            ['reminder_day', 'یادآوری یک روز قبل', "یادآوری: فردا {time} نوبت اصلاح داری با {barber}.\nلغو یا جابه‌جایی: {link}\n{site}"],
            ['reminder_hour', 'یادآوری دو ساعت قبل', "{name} عزیز، ساعت {time} منتظرت هستیم.\n{site}"],
            ['review_request', 'درخواست نظر', "ممنون که امروز آمدی {name}. نظرت درباره کار {barber} چی بود؟\n{link}\n{site}"],
            ['prescription', 'نسخه مراقبتی آرایشگر', "{barber} امروز برای موهایت از {products} استفاده کرد.\nبا کد {coupon} تا ۴۸ ساعت {discount}٪ تخفیف داری:\n{link}\n{site}"],
            ['cycle_reminder', 'یادآوری چرخه اصلاح', "{name} عزیز، حدود {days} روز از آخرین اصلاحت گذشته. نزدیک‌ترین وقت خالی: {slot}\nرزرو سریع: {link}\n{site}"],
            ['waitlist_offer', 'لیست انتظار: وقت خالی شد', "یک وقت خالی شد: {date} ساعت {time} با {barber}.\nتا {minutes} دقیقه برای تو نگه داشته شده:\n{link}\n{site}"],
            ['birthday', 'تبریک تولد', "تولدت مبارک {name}! هدیه ما: {discount}٪ تخفیف اصلاح یا خرید تا یک هفته با کد {coupon}\n{site}"],
            ['order_paid', 'سفارش پرداخت شد', "{name} عزیز، سفارش {code} به مبلغ {amount} پرداخت شد.\n{site}"],
            ['order_shipped', 'ارسال سفارش', "سفارش {code} ارسال شد.\nکد رهگیری: {tracking}\n{site}"],
            ['order_ready', 'آماده تحویل در سالن', "سفارش {code} آماده است و در سالن تحویلت می‌دهیم.\n{site}"],
            ['giftcard', 'کارت هدیه', "{recipient} عزیز، {sender} برایت کارت هدیه {amount} در {site} فرستاده.\n«{message}»\nکد: {code}\n{link}"],
            ['membership_active', 'فعال شدن اشتراک', "{name} عزیز، اشتراک {plan} فعال شد و تا {until} اعتبار دارد.\n{site}"],
            ['admin_new_booking', 'به مدیر: نوبت جدید', "نوبت جدید: {name} — {services}\n{date} {time} با {barber}"],
            ['admin_new_order', 'به مدیر: سفارش جدید', "سفارش جدید {code} به مبلغ {amount} از {name}"],
            ['staff_2fa', 'کد ورود مدیریت', "کد ورود پنل مدیریت {site}: {code}"],
        ];
    }
}
