<?php
declare(strict_types=1);

/**
 * Smart waitlist: when a slot frees up, the first matching person gets an SMS and the slot
 * is held for them for N minutes (default 10). If they don't claim it, the next person gets it.
 */
final class Waitlist
{
    public const OFFER_MINUTES = 10;

    public static function join(int $userId, string $day, ?int $staffId, array $serviceIds): int
    {
        $exists = DB::val("SELECT id FROM waitlist WHERE user_id=? AND day=? AND status='waiting'", [$userId, $day]);
        if ($exists) {
            DB::update('waitlist', ['staff_id' => $staffId ?: null, 'service_ids' => implode(',', $serviceIds)], 'id=?', [$exists]);
            return (int)$exists;
        }
        return DB::insert('waitlist', [
            'user_id' => $userId, 'day' => $day, 'staff_id' => $staffId ?: null,
            'service_ids' => implode(',', array_map('intval', $serviceIds)), 'status' => 'waiting', 'created_at' => now(),
        ]);
    }

    public static function onSlotFreed(int $staffId, string $startAt, string $endAt): void
    {
        try {
            Slots::clearCache();
            $day = substr($startAt, 0, 10);
            $start = strtotime($startAt);
            if ($start < time() + 20 * 60) return; // too late to be useful
            $rows = DB::all("SELECT * FROM waitlist WHERE day=? AND status='waiting' AND (staff_id IS NULL OR staff_id=?) ORDER BY id", [$day, $staffId]);
            foreach ($rows as $w) {
                $serviceIds = array_filter(array_map('intval', explode(',', $w['service_ids'])));
                $can = array_filter(Catalog::staffFor($serviceIds), fn($s) => (int)$s['id'] === $staffId);
                if (!$can) continue;
                $q = Catalog::quote($staffId, $serviceIds);
                if (!Slots::isFree($staffId, $start, $q['duration'], null, true)) continue;
                $user = DB::find('users', (int)$w['user_id']);
                if (!$user || $user['status'] !== 'active') continue;
                // Already has a booking that day? skip.
                if (DB::val("SELECT id FROM bookings WHERE user_id=? AND DATE(start_at)=? AND status IN ('pending','confirmed','awaiting_payment','held')", [$user['id'], $day])) {
                    DB::update('waitlist', ['status' => 'booked'], 'id=?', [$w['id']]);
                    continue;
                }
                $r = BookingService::create([
                    'user' => $user, 'staff_id' => $staffId, 'service_ids' => $serviceIds,
                    'date' => $day, 'time' => date('H:i', $start), 'source' => 'online',
                    'ignore_notice' => true, 'status' => 'held',
                ]);
                if (!$r['ok']) continue;
                $b = $r['bookings'][0];
                $exp = date('Y-m-d H:i:s', time() + self::OFFER_MINUTES * 60);
                DB::update('bookings', ['status' => 'held', 'hold_expires_at' => $exp], 'id=?', [$b['id']]);
                $token = bin2hex(random_bytes(12));
                DB::update('waitlist', [
                    'status' => 'offered', 'token' => $token, 'offer_start' => $b['start_at'],
                    'offer_staff_id' => $staffId, 'offer_expires_at' => $exp,
                ], 'id=?', [$w['id']]);
                $staff = DB::find('staff', $staffId);
                Sms::template($user['mobile'], 'waitlist_offer', [
                    'date' => Jalali::dayLabel($b['start_at']),
                    'time' => fa_digits(date('H:i', $start)),
                    'barber' => $staff['name'] ?? '',
                    'minutes' => fa_digits(self::OFFER_MINUTES),
                    'link' => abs_url('waitlist/' . $token),
                ]);
                return; // one offer per freed slot
            }
        } catch (Throwable $e) {
            Logger::error('waitlist: ' . $e->getMessage());
        }
    }

    /** Cron: expire unclaimed offers and pass the slot on. */
    public static function expireOffers(): int
    {
        $n = 0;
        foreach (DB::all("SELECT * FROM waitlist WHERE status='offered' AND offer_expires_at < ?", [now()]) as $w) {
            DB::update('waitlist', ['status' => 'expired'], 'id=?', [$w['id']]);
            $b = DB::one("SELECT * FROM bookings WHERE user_id=? AND staff_id=? AND start_at=? AND status='held'", [$w['user_id'], $w['offer_staff_id'], $w['offer_start']]);
            if ($b && BookingService::release((int)$b['id'], 'expired', ['held'], true)) {
                self::onSlotFreed((int)$b['staff_id'], $b['start_at'], $b['end_at']);
            }
            $n++;
        }
        // Old waiting entries
        DB::run("UPDATE waitlist SET status='expired' WHERE status='waiting' AND day < ?", [date('Y-m-d')]);
        return $n;
    }
}
