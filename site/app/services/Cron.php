<?php
declare(strict_types=1);

/**
 * Scheduled jobs. Run every 5 minutes via the host's cron (cPanel/DirectAdmin) or let the
 * pseudo-cron trigger it from page visits.
 */
final class Cron
{
    public static function run(): array
    {
        $lock = STORAGE_PATH . '/cache/cron.lock';
        $fp = @fopen($lock, 'c');
        if ($fp && !flock($fp, LOCK_EX | LOCK_NB)) return ['skipped' => 'locked'];
        $log = [];
        $jobs = [
            'expire_holds' => [self::class, 'expireHolds'],
            'waitlist' => [Waitlist::class, 'expireOffers'],
            'reminders' => [self::class, 'reminders'],
            'reviews' => [self::class, 'reviewRequests'],
            'prescriptions' => [self::class, 'prescriptions'],
            'cycle' => [self::class, 'cycleReminders'],
            'birthdays' => [self::class, 'birthdays'],
            'orders' => [self::class, 'staleOrders'],
            'memberships' => [self::class, 'memberships'],
            'cleanup' => [self::class, 'cleanup'],
        ];
        foreach ($jobs as $name => $fn) {
            try {
                $log[$name] = $fn();
            } catch (Throwable $e) {
                $log[$name] = 'error: ' . $e->getMessage();
                Logger::error("cron $name: " . $e->getMessage());
            }
        }
        self::markRun();
        if ($fp) { flock($fp, LOCK_UN); fclose($fp); }
        return $log;
    }

    /** Last run time, kept in its own file so the settings cache isn't rebuilt every five minutes. */
    public static function lastRun(): string
    {
        $f = STORAGE_PATH . '/cache/cron-last-run';
        return is_file($f) ? date('Y-m-d H:i:s', (int)filemtime($f)) : '';
    }

    private static function markRun(): void
    {
        @touch(STORAGE_PATH . '/cache/cron-last-run');
    }

    /** Called on page views; runs the jobs at most every 5 minutes, after the response is sent. */
    public static function pseudo(): void
    {
        $last = self::lastRun();
        if ($last && strtotime($last) > time() - 300) return;
        $flag = STORAGE_PATH . '/cache/pseudo-cron.flag';
        if (is_file($flag) && filemtime($flag) > time() - 240) return;
        @touch($flag);
        register_shutdown_function(function () {
            if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
            elseif (function_exists('litespeed_finish_request')) litespeed_finish_request();
            ignore_user_abort(true);
            @set_time_limit(60);
            try { self::run(); } catch (Throwable $e) { Logger::error('pseudo cron: ' . $e->getMessage()); }
        });
    }

    public static function expireHolds(): int
    {
        $n = 0;
        foreach (DB::all("SELECT id, code, group_code FROM bookings WHERE status='awaiting_payment' AND hold_expires_at < ?", [now()]) as $row) {
            // Someone is at the bank right now: leave the chair alone until that payment returns or goes stale.
            $mainId = $row['group_code'] ? (int)DB::val('SELECT MIN(id) FROM bookings WHERE group_code=?', [$row['group_code']]) : (int)$row['id'];
            if (DB::val("SELECT id FROM payments WHERE purpose='booking' AND ref_id=? AND status='init' AND created_at > ?", [$mainId, date('Y-m-d H:i:s', time() - 20 * 60)])) continue;
            $old = BookingService::release((int)$row['id'], 'expired', ['awaiting_payment'], true, '', now());
            if (!$old) continue;
            Waitlist::onSlotFreed((int)$old['staff_id'], $old['start_at'], $old['end_at']);
            $n++;
        }
        return $n;
    }

    public static function reminders(): int
    {
        $n = 0;
        // Day-before reminder: bookings starting in 20–28 hours.
        $rows = DB::all("SELECT b.*, u.mobile, u.name uname, s.name sname FROM bookings b JOIN users u ON u.id=b.user_id JOIN staff s ON s.id=b.staff_id
            WHERE b.status IN ('confirmed','pending') AND b.reminder_day_sent=0 AND b.guest_name IS NULL AND b.start_at BETWEEN ? AND ?",
            [date('Y-m-d H:i:s', time() + 20 * 3600), date('Y-m-d H:i:s', time() + 28 * 3600)]);
        foreach ($rows as $b) {
            Sms::template($b['mobile'], 'reminder_day', [
                'name' => $b['uname'] ?: 'مشتری', 'time' => fa_digits(date('H:i', strtotime($b['start_at']))),
                'barber' => $b['sname'], 'link' => abs_url('b/' . $b['code'] . '/' . BookingService::token($b, 'manage')),
            ]);
            DB::update('bookings', ['reminder_day_sent' => 1], 'id=?', [$b['id']]);
            $n++;
        }
        // Two hours before.
        $rows = DB::all("SELECT b.*, u.mobile, u.name uname FROM bookings b JOIN users u ON u.id=b.user_id
            WHERE b.status IN ('confirmed','pending') AND b.reminder_hour_sent=0 AND b.guest_name IS NULL AND b.start_at BETWEEN ? AND ?",
            [now(), date('Y-m-d H:i:s', time() + 2 * 3600 + 300)]);
        foreach ($rows as $b) {
            if (strtotime($b['created_at']) > time() - 3 * 3600) { DB::update('bookings', ['reminder_hour_sent' => 1], 'id=?', [$b['id']]); continue; }
            Sms::template($b['mobile'], 'reminder_hour', ['name' => $b['uname'] ?: 'مشتری', 'time' => fa_digits(date('H:i', strtotime($b['start_at'])))]);
            DB::update('bookings', ['reminder_hour_sent' => 1], 'id=?', [$b['id']]);
            $n++;
        }
        return $n;
    }

    public static function reviewRequests(): int
    {
        if (!Settings::bool('review_request_enabled')) return 0;
        $rows = DB::all("SELECT b.*, u.mobile, u.name uname, s.name sname FROM bookings b JOIN users u ON u.id=b.user_id JOIN staff s ON s.id=b.staff_id
            WHERE b.status='completed' AND b.review_sms_sent=0 AND b.guest_name IS NULL AND b.completed_at < ? AND b.completed_at > ?",
            [date('Y-m-d H:i:s', time() - 3600), date('Y-m-d H:i:s', time() - 3 * 86400)]);
        foreach ($rows as $b) {
            Sms::template($b['mobile'], 'review_request', [
                'name' => $b['uname'] ?: 'دوست', 'barber' => $b['sname'],
                'link' => abs_url('review/' . $b['code'] . '/' . BookingService::token($b, 'review')),
            ]);
            DB::update('bookings', ['review_sms_sent' => 1], 'id=?', [$b['id']]);
        }
        return count($rows);
    }

    public static function prescriptions(): int
    {
        $rows = DB::all('SELECT * FROM prescriptions WHERE sent=0 AND send_at <= ? LIMIT 50', [now()]);
        foreach ($rows as $rx) {
            $u = DB::find('users', (int)$rx['user_id']);
            $st = DB::find('staff', (int)$rx['staff_id']);
            $c = DB::find('coupons', (int)$rx['coupon_id']);
            $ids = array_filter(array_map('intval', explode(',', $rx['product_ids'])));
            $names = $ids ? DB::col('SELECT name FROM products WHERE id IN (' . DB::in($ids) . ')', $ids) : [];
            if ($u && $names) {
                Sms::template($u['mobile'], 'prescription', [
                    'barber' => $st['name'] ?? 'آرایشگرت', 'products' => implode(' و ', array_slice($names, 0, 3)),
                    'coupon' => $c['code'] ?? '', 'discount' => fa_digits($c['value'] ?? ''),
                    'link' => abs_url('rx/' . Extras::prescriptionToken($rx)),
                ]);
            }
            DB::update('prescriptions', ['sent' => 1], 'id=?', [$rx['id']]);
        }
        return count($rows);
    }

    /** Learns each customer's haircut cycle and nudges them ~2 days before it's due (10:00–20:00 only). */
    public static function cycleReminders(): int
    {
        if (!Settings::bool('cycle_reminder_enabled')) return 0;
        $h = (int)date('G');
        if ($h < 10 || $h >= 20) return 0;
        $rows = DB::all("SELECT * FROM users WHERE role='customer' AND status='active' AND sms_opt_in=1 AND avg_interval_days IS NOT NULL AND last_visit_at IS NOT NULL
            AND cycle_reminded_at IS NULL AND DATE_ADD(last_visit_at, INTERVAL (avg_interval_days - 2) DAY) <= ? LIMIT 30", [now()]);
        $n = 0;
        foreach ($rows as $u) {
            $future = DB::val("SELECT id FROM bookings WHERE user_id=? AND start_at > ? AND status IN ('pending','confirmed','awaiting_payment')", [$u['id'], now()]);
            if (!$future) {
                $last = DB::one("SELECT * FROM bookings WHERE user_id=? AND status='completed' ORDER BY start_at DESC LIMIT 1", [$u['id']]);
                $slotText = '';
                if ($last) {
                    $sids = array_map('intval', DB::col('SELECT service_id FROM booking_items WHERE booking_id=?', [$last['id']]));
                    $next = Slots::next($sids, (int)$last['staff_id'], 1, 5);
                    if ($next) {
                        $st = DB::find('staff', (int)$last['staff_id']);
                        $slotText = Jalali::dayLabel($next[0]['date']) . ' ساعت ' . fa_digits($next[0]['time']) . ' با ' . ($st['name'] ?? '');
                    }
                }
                Sms::template($u['mobile'], 'cycle_reminder', [
                    'name' => $u['name'] ?: 'دوست', 'days' => fa_digits((int)round((time() - strtotime($u['last_visit_at'])) / 86400)),
                    'slot' => $slotText ?: 'همین هفته', 'link' => abs_url('book', ['repeat' => 1]),
                ]);
                $n++;
            }
            DB::update('users', ['cycle_reminded_at' => now()], 'id=?', [$u['id']]);
        }
        return $n;
    }

    public static function birthdays(): int
    {
        if (!Settings::bool('birthday_sms_enabled')) return 0;
        $h = (int)date('G');
        if ($h < 10 || $h >= 13) return 0;
        $key = 'birthday_run_' . date('Y-m-d');
        if (Settings::get($key)) return 0;
        // Birth dates are stored as Gregorian; compare Jalali month/day.
        [, $jm, $jd] = Jalali::fromGregorian((int)date('Y'), (int)date('n'), (int)date('j'));
        $n = 0;
        foreach (DB::all("SELECT * FROM users WHERE role='customer' AND status='active' AND birth_date IS NOT NULL AND sms_opt_in=1") as $u) {
            $t = strtotime($u['birth_date']);
            [, $bm, $bd] = Jalali::fromGregorian((int)date('Y', $t), (int)date('n', $t), (int)date('j', $t));
            if ($bm !== $jm || $bd !== $jd) continue;
            $c = Coupons::personal((int)$u['id'], Settings::int('birthday_discount_pct', 15), 'all', 24 * 7, 'هدیه تولد', 'B');
            Sms::template($u['mobile'], 'birthday', ['name' => $u['name'] ?: 'دوست', 'discount' => fa_digits($c['value']), 'coupon' => $c['code']]);
            $n++;
        }
        Settings::set($key, '1');
        DB::run("DELETE FROM settings WHERE `key` LIKE 'birthday_run_%' AND `key` <> ?", [$key]);
        Settings::flush();
        return $n;
    }

    /** Cancel shop orders that were never paid (releases stock) after 45 minutes. */
    public static function staleOrders(): int
    {
        $rows = DB::all("SELECT * FROM orders WHERE status='awaiting_payment' AND created_at < ?", [date('Y-m-d H:i:s', time() - 45 * 60)]);
        foreach ($rows as $o) Orders::cancel($o, 'پرداخت انجام نشد');
        DB::run("UPDATE gift_cards SET status='void' WHERE status='awaiting_payment' AND created_at < ?", [date('Y-m-d H:i:s', time() - 86400)]);
        DB::run("UPDATE memberships SET status='cancelled' WHERE status='awaiting_payment' AND created_at < ?", [date('Y-m-d H:i:s', time() - 86400)]);
        return count($rows);
    }

    public static function memberships(): int
    {
        return DB::exec("UPDATE memberships SET status='expired' WHERE status='active' AND ends_at < ?", [now()]);
    }

    public static function cleanup(): string
    {
        RateLimiter::cleanup();
        DB::run('DELETE FROM otp_codes WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
        DB::run('DELETE FROM sms_logs WHERE created_at < ?', [date('Y-m-d H:i:s', strtotime('-180 days'))]);
        DB::run('DELETE FROM activity_logs WHERE created_at < ?', [date('Y-m-d H:i:s', strtotime('-365 days'))]);
        DB::run("UPDATE payments SET status='failed', message='منقضی' WHERE status='init' AND created_at < ?", [date('Y-m-d H:i:s', time() - 86400)]);
        // Expired session files
        foreach (glob(STORAGE_PATH . '/sessions/sess_*') ?: [] as $f) if (filemtime($f) < time() - 86400 * 2) @unlink($f);
        return 'ok';
    }
}
