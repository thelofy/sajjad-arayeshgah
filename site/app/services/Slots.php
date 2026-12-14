<?php
declare(strict_types=1);

/**
 * Availability engine.
 * A slot is free when the whole continuous duration of the chosen services fits inside the
 * barber's working hours, outside breaks, time off, holidays and other bookings.
 * Candidate starts are the regular grid plus the exact end of every busy block, so the
 * day packs tightly without dead gaps.
 */
final class Slots
{
    /** Statuses that occupy the chair. Holds count only until they expire. */
    public const BUSY = ['pending', 'confirmed', 'completed'];
    public const HOLD = ['awaiting_payment', 'held'];

    /** Per-request caches so a 3-week calendar needs a handful of queries, not hundreds. */
    private static array $hoursCache = [];
    private static array $busyCache = [];
    private static ?array $holidayCache = null;

    /** Load hours + bookings + time off for these barbers over a date range in 3 queries. */
    public static function preload(array $staffIds, string $from, string $to): void
    {
        $staffIds = array_values(array_unique(array_map('intval', $staffIds)));
        if (!$staffIds) return;
        $in = DB::in($staffIds);
        foreach ($staffIds as $sid) self::$hoursCache[$sid] ??= [];
        foreach (DB::all("SELECT staff_id, weekday, start_time, end_time, kind FROM staff_hours WHERE staff_id IN ($in) ORDER BY start_time", $staffIds) as $h) {
            self::$hoursCache[(int)$h['staff_id']][(int)$h['weekday']][$h['kind']][] = [$h['start_time'], $h['end_time']];
        }
        $end = date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00';
        $start = $from . ' 00:00:00';
        $byDay = [];
        $params = array_merge($staffIds, [$end, $start, now()]);
        foreach (DB::all("SELECT staff_id, start_at, end_at FROM bookings WHERE staff_id IN ($in) AND start_at < ? AND end_at > ?
                AND (status IN ('pending','confirmed','completed') OR (status IN ('awaiting_payment','held') AND hold_expires_at > ?))", $params) as $b) {
            $byDay[(int)$b['staff_id']][substr($b['start_at'], 0, 10)][] = [strtotime($b['start_at']), strtotime($b['end_at'])];
        }
        $off = DB::all("SELECT staff_id, starts_at, ends_at FROM staff_timeoff WHERE staff_id IN ($in) AND starts_at < ? AND ends_at > ?", array_merge($staffIds, [$end, $start]));
        for ($d = $from; $d <= $to; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
            $ds = strtotime($d);
            $de = $ds + 86400;
            foreach ($staffIds as $sid) {
                $blocks = $byDay[$sid][$d] ?? [];
                foreach ($off as $t) {
                    if ((int)$t['staff_id'] !== $sid) continue;
                    $ts = strtotime($t['starts_at']);
                    $te = strtotime($t['ends_at']);
                    if ($ts < $de && $te > $ds) $blocks[] = [$ts, $te];
                }
                self::$busyCache[$sid . '|' . $d] = $blocks;
            }
        }
    }

    public static function clearCache(): void
    {
        self::$hoursCache = [];
        self::$busyCache = [];
        self::$holidayCache = null;
        self::$offpeakRules = null;
    }

    private static function hours(int $staffId, int $weekday, string $kind): array
    {
        if (!isset(self::$hoursCache[$staffId])) {
            self::$hoursCache[$staffId] = [];
            foreach (DB::all('SELECT weekday, start_time, end_time, kind FROM staff_hours WHERE staff_id=? ORDER BY start_time', [$staffId]) as $h) {
                self::$hoursCache[$staffId][(int)$h['weekday']][$h['kind']][] = [$h['start_time'], $h['end_time']];
            }
        }
        return self::$hoursCache[$staffId][$weekday][$kind] ?? [];
    }

    public static function busyBlocks(int $staffId, string $date, ?int $excludeBookingId = null): array
    {
        if ($excludeBookingId === null && isset(self::$busyCache[$staffId . '|' . $date])) {
            $blocks = self::$busyCache[$staffId . '|' . $date];
            foreach (self::hours($staffId, iran_weekday($date), 'break') as [$s, $e]) $blocks[] = [strtotime("$date $s"), strtotime("$date $e")];
            return $blocks;
        }
        $dayStart = $date . ' 00:00:00';
        $dayEnd = date('Y-m-d', strtotime($date . ' +1 day')) . ' 00:00:00';
        $params = [$staffId, $dayEnd, $dayStart, now()];
        $sql = "SELECT id, start_at, end_at FROM bookings WHERE staff_id=? AND start_at < ? AND end_at > ?
                AND (status IN ('pending','confirmed','completed') OR (status IN ('awaiting_payment','held') AND hold_expires_at > ?))";
        if ($excludeBookingId) { $sql .= ' AND id<>?'; $params[] = $excludeBookingId; }
        $blocks = [];
        foreach (DB::all($sql, $params) as $b) $blocks[] = [strtotime($b['start_at']), strtotime($b['end_at'])];
        foreach (DB::all('SELECT starts_at, ends_at FROM staff_timeoff WHERE staff_id=? AND starts_at < ? AND ends_at > ?', [$staffId, $dayEnd, $dayStart]) as $t) {
            $blocks[] = [strtotime($t['starts_at']), strtotime($t['ends_at'])];
        }
        foreach (self::hours($staffId, iran_weekday($date), 'break') as [$s, $e]) {
            $blocks[] = [strtotime("$date $s"), strtotime("$date $e")];
        }
        return $blocks;
    }

    public static function workIntervals(int $staffId, string $date): array
    {
        if (self::isHoliday($date)) return [];
        $out = [];
        foreach (self::hours($staffId, iran_weekday($date), 'work') as [$s, $e]) {
            $out[] = [strtotime("$date $s"), strtotime("$date $e")];
        }
        return $out;
    }

    public static function isHoliday(string $date): bool
    {
        if (self::$holidayCache === null) {
            self::$holidayCache = array_flip(DB::col('SELECT day FROM holidays WHERE day >= ?', [date('Y-m-d', strtotime('-1 day'))]));
        }
        return isset(self::$holidayCache[$date]);
    }

    public static function withinBookingWindow(string $date): bool
    {
        $today = date('Y-m-d');
        $last = date('Y-m-d', strtotime('+' . Settings::int('booking_days_ahead', 21) . ' days'));
        return $date >= $today && $date <= $last;
    }

    /**
     * Free start times (timestamps) for one barber on one date.
     * $ignoreNotice: admin/walk-in can book right now.
     */
    public static function forStaff(int $staffId, string $date, int $durationMin, ?int $excludeBookingId = null, bool $ignoreNotice = false): array
    {
        if ($durationMin <= 0) return [];
        $work = self::workIntervals($staffId, $date);
        if (!$work) return [];
        $busy = self::busyBlocks($staffId, $date, $excludeBookingId);
        $step = max(5, Settings::int('slot_step_min', 15)) * 60;
        $dur = $durationMin * 60;
        $earliest = $ignoreNotice ? time() - 300 : time() + Settings::int('booking_min_notice_min', 60) * 60;
        $result = [];
        foreach ($work as [$ws, $we]) {
            $cands = [];
            for ($t = $ws; $t + $dur <= $we; $t += $step) $cands[] = $t;
            foreach ($busy as [, $be]) if ($be >= $ws && $be + $dur <= $we) $cands[] = $be;
            sort($cands);
            foreach (array_unique($cands) as $t) {
                if ($t < $earliest) continue;
                $end = $t + $dur;
                $ok = true;
                foreach ($busy as [$bs, $be]) {
                    if ($t < $be && $end > $bs) { $ok = false; break; }
                }
                if ($ok) $result[] = $t;
            }
        }
        // Drop "packing" starts that sit within 5 minutes of a grid start to keep the list tidy.
        $clean = [];
        foreach ($result as $t) {
            $last = end($clean);
            if ($last !== false && $t - $last < 5 * 60) continue;
            $clean[] = $t;
        }
        return $clean;
    }

    /** Is this exact start free for this barber? (re-checked inside the booking transaction) */
    public static function isFree(int $staffId, int $start, int $durationMin, ?int $excludeBookingId = null, bool $ignoreNotice = false): bool
    {
        $date = date('Y-m-d', $start);
        $end = $start + $durationMin * 60;
        if (!$ignoreNotice && $start < time() + Settings::int('booking_min_notice_min', 60) * 60) return false;
        $inWork = false;
        foreach (self::workIntervals($staffId, $date) as [$ws, $we]) {
            if ($start >= $ws && $end <= $we) { $inWork = true; break; }
        }
        if (!$inWork) return false;
        foreach (self::busyBlocks($staffId, $date, $excludeBookingId) as [$bs, $be]) {
            if ($start < $be && $end > $bs) return false;
        }
        return true;
    }

    /**
     * Slots for a date across barbers who can do the services.
     * @return array<string, array> "H:i" => [staff ids]
     */
    public static function forDay(array $serviceIds, string $date, ?int $staffId = null, bool $onlineOnly = true, bool $ignoreNotice = false): array
    {
        $pool = Catalog::staffFor($serviceIds, $onlineOnly);
        $staffList = $staffId ? array_filter($pool, fn($s) => (int)$s['id'] === $staffId) : $pool;
        $map = [];
        self::preload(array_map(fn($s) => (int)$s['id'], $staffList), $date, $date);
        foreach ($staffList as $st) {
            $q = Catalog::quote((int)$st['id'], $serviceIds);
            foreach (self::forStaff((int)$st['id'], $date, $q['duration'], null, $ignoreNotice) as $t) {
                $map[date('H:i', $t)][] = (int)$st['id'];
            }
        }
        ksort($map);
        return $map;
    }

    /** Which dates in the window have at least one free slot (for the calendar). */
    public static function availableDates(array $serviceIds, ?int $staffId = null, int $days = 0): array
    {
        $days = $days ?: Settings::int('booking_days_ahead', 21);
        $staffList = Catalog::staffFor($serviceIds);
        if ($staffId) $staffList = array_filter($staffList, fn($s) => (int)$s['id'] === $staffId);
        $quotes = [];
        foreach ($staffList as $st) $quotes[(int)$st['id']] = Catalog::quote((int)$st['id'], $serviceIds)['duration'];
        $from = date('Y-m-d');
        $to = date('Y-m-d', strtotime("+$days day"));
        self::preload(array_keys($quotes), $from, $to);
        $out = [];
        for ($i = 0; $i <= $days; $i++) {
            $d = date('Y-m-d', strtotime("+$i day"));
            $out[$d] = false;
            foreach ($quotes as $sid => $dur) {
                if (self::forStaff($sid, $d, $dur)) { $out[$d] = true; break; }
            }
        }
        return $out;
    }

    /** Next N free slots from now (for "who's free today" and cycle reminders). */
    public static function next(array $serviceIds, ?int $staffId = null, int $limit = 6, int $maxDays = 7): array
    {
        $found = [];
        for ($i = 0; $i <= $maxDays && count($found) < $limit; $i++) {
            $d = date('Y-m-d', strtotime("+$i day"));
            foreach (self::forDay($serviceIds, $d, $staffId) as $hm => $staffIds) {
                $found[] = ['date' => $d, 'time' => $hm, 'staff' => $staffIds];
                if (count($found) >= $limit) break;
            }
        }
        return $found;
    }

    /** Off-peak discount percent for a start time (0 if none). */
    private static ?array $offpeakRules = null;

    /** Best off-peak discount for a slot start; rules are loaded once per request. */
    public static function offpeakPct(int $start): int
    {
        self::$offpeakRules ??= DB::all('SELECT weekday, day, start_time, end_time, discount_pct FROM offpeak_rules WHERE active=1');
        if (!self::$offpeakRules) return 0;
        $date = date('Y-m-d', $start);
        $time = date('H:i:s', $start);
        $w = iran_weekday($date);
        $best = 0;
        foreach (self::$offpeakRules as $r) {
            if ($r['start_time'] > $time || $r['end_time'] <= $time) continue;
            $match = $r['day'] !== null ? $r['day'] === $date : ($r['weekday'] === null || (int)$r['weekday'] === $w);
            if ($match) $best = max($best, (int)$r['discount_pct']);
        }
        return $best;
    }
}
