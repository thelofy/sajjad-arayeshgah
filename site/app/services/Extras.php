<?php
declare(strict_types=1);

/** Gift cards, memberships, prescriptions, product quiz. */
final class Extras
{
    // ---------- Gift cards ----------
    public static function newGiftCode(): string
    {
        do {
            $c = 'G' . random_code(9);
        } while (DB::val('SELECT id FROM gift_cards WHERE code=?', [$c]));
        return $c;
    }

    /** @return bool false when the card was no longer waiting for payment (e.g. voided) */
    public static function activateGiftCard(int $id): bool
    {
        $g = DB::find('gift_cards', $id);
        if (!$g) return false;
        $n = DB::run("UPDATE gift_cards SET status='active', expires_at=? WHERE id=? AND status='awaiting_payment'", [date('Y-m-d H:i:s', strtotime('+1 year')), $id])->rowCount();
        if ($n !== 1) return false;
        if ($g['recipient_mobile']) {
            Sms::template($g['recipient_mobile'], 'giftcard', [
                'recipient' => $g['recipient_name'] ?: 'دوست', 'sender' => $g['sender_name'] ?: 'یک دوست',
                'amount' => money($g['amount']), 'message' => str_limit($g['message'] ?? '', 80),
                'code' => $g['code'], 'link' => abs_url('gift/' . $g['code']),
            ]);
        }
        return true;
    }

    /** Redeem a gift card into the customer's main wallet. */
    public static function redeemGiftCard(string $code, int $userId): array
    {
        $code = strtoupper(trim(en_digits($code)));
        return DB::tx(function () use ($code, $userId) {
            $g = DB::one('SELECT * FROM gift_cards WHERE code=? FOR UPDATE', [$code]);
            if (!$g || $g['status'] !== 'active' || (int)$g['balance'] <= 0) return ['ok' => false, 'error' => 'کارت هدیه معتبر نیست یا قبلا استفاده شده.'];
            if ($g['expires_at'] && $g['expires_at'] < now()) return ['ok' => false, 'error' => 'مهلت این کارت هدیه تمام شده.'];
            Wallet::move($userId, (int)$g['balance'], 'کارت هدیه ' . $g['code'], 'main', 'giftcard', (int)$g['id']);
            DB::update('gift_cards', ['balance' => 0, 'status' => 'used', 'redeemed_by' => $userId], 'id=?', [$g['id']]);
            return ['ok' => true, 'amount' => (int)$g['balance']];
        });
    }

    // ---------- Memberships ----------
    /** @return bool false when the membership was no longer waiting for payment */
    public static function activateMembership(int $id): bool
    {
        $res = DB::tx(function () use ($id) {
            $m = DB::one('SELECT * FROM memberships WHERE id=? FOR UPDATE', [$id]);
            if (!$m || $m['status'] !== 'awaiting_payment') return null;
            $plan = DB::find('membership_plans', (int)$m['plan_id']);
            $perks = json_decode((string)($plan['perks'] ?? '[]'), true) ?: [];
            $rem = [];
            foreach ($perks as $pk) $rem[(string)(int)$pk['service_id']] = (int)$pk['count'];
            // Renewing: extend from the end of the current membership and carry its unused perks over.
            $cur = BookingService::activeMembership((int)$m['user_id'], true);
            $start = $cur ? $cur['ends_at'] : now();
            if ($cur) {
                foreach (json_decode((string)$cur['remaining'], true) ?: [] as $sid => $n) {
                    if ((int)$n > 0) $rem[(string)$sid] = ($rem[(string)$sid] ?? 0) + (int)$n;
                }
                DB::update('memberships', ['status' => 'expired', 'remaining' => '{}'], 'id=?', [$cur['id']]);
            }
            $end = date('Y-m-d H:i:s', strtotime($start . ' +' . (int)$plan['duration_days'] . ' days'));
            DB::update('memberships', ['status' => 'active', 'starts_at' => now(), 'ends_at' => $end, 'remaining' => json_encode($rem), 'shop_discount_pct' => (int)$plan['shop_discount_pct']], 'id=?', [$id]);
            return [$m, $plan, $end];
        });
        if (!$res) return false;
        [$m, $plan, $end] = $res;
        $u = DB::find('users', (int)$m['user_id']);
        Sms::template($u['mobile'], 'membership_active', ['name' => $u['name'] ?: 'مشتری', 'plan' => $plan['name'], 'until' => Jalali::format($end, 'j F Y')]);
        return true;
    }

    public static function planPerksText(array $plan): array
    {
        $perks = json_decode((string)$plan['perks'], true) ?: [];
        $out = [];
        foreach ($perks as $pk) {
            $s = DB::find('services', (int)$pk['service_id']);
            if ($s) $out[] = fa_digits((int)$pk['count']) . ' بار ' . $s['name'];
        }
        if ((int)$plan['shop_discount_pct'] > 0) $out[] = fa_digits($plan['shop_discount_pct']) . '٪ تخفیف دائمی فروشگاه';
        return $out;
    }

    // ---------- Barber's prescription ----------
    public static function prescribe(array $booking, array $productIds): ?int
    {
        $productIds = array_values(array_unique(array_filter(array_map('intval', $productIds))));
        if (!$productIds || !$booking['user_id']) return null;
        $pct = Settings::int('prescription_discount_pct', 10);
        $coupon = Coupons::personal((int)$booking['user_id'], $pct, 'shop', 48 + intdiv(Settings::int('prescription_delay_min', 60), 60), 'نسخه مراقبتی نوبت ' . $booking['code'], 'RX');
        return DB::insert('prescriptions', [
            'booking_id' => $booking['id'], 'user_id' => $booking['user_id'], 'staff_id' => $booking['staff_id'],
            'product_ids' => implode(',', $productIds), 'coupon_id' => $coupon['id'],
            'send_at' => date('Y-m-d H:i:s', time() + Settings::int('prescription_delay_min', 60) * 60),
            'created_at' => now(),
        ]);
    }

    public static function prescriptionToken(array $rx): string
    {
        return $rx['id'] . '-' . substr(hash_hmac('sha256', 'rx|' . $rx['id'], (string)config('app.key')), 0, 10);
    }

    public static function prescriptionFromToken(string $t): ?array
    {
        if (!preg_match('/^(\d+)-([a-f0-9]{10})$/', $t, $m)) return null;
        $rx = DB::find('prescriptions', (int)$m[1]);
        return ($rx && hash_equals(self::prescriptionToken($rx), $t)) ? $rx : null;
    }

    // ---------- Product quiz ----------
    public const QUIZ = [
        'hair' => ['label' => 'جنس موهایت', 'options' => ['straight' => 'صاف و پرپشت', 'wavy' => 'موج‌دار', 'curly' => 'فر', 'thin' => 'نازک یا کم‌پشت']],
        'finish' => ['label' => 'ظاهر دلخواه', 'options' => ['matte' => 'مات و طبیعی', 'natural' => 'کمی براق', 'shine' => 'براق و مرتب']],
        'hold' => ['label' => 'قدرت نگه‌دارندگی', 'options' => ['light' => 'سبک، حالت آزاد', 'medium' => 'متوسط، تمام روز', 'strong' => 'قوی، مدل ثابت']],
    ];

    public static function quizResults(string $hair, string $finish, string $hold, int $limit = 3): array
    {
        $products = DB::all("SELECT * FROM products WHERE active=1 AND stock>0 AND (finish IS NOT NULL OR hold IS NOT NULL OR hair_types IS NOT NULL)");
        $holdRank = ['light' => 1, 'medium' => 2, 'strong' => 3];
        foreach ($products as &$p) {
            $score = 0;
            $types = array_filter(explode(',', (string)$p['hair_types']));
            if (in_array($hair, $types, true)) $score += 3;
            if ($p['finish'] === $finish) $score += 3;
            if ($p['hold'] && isset($holdRank[$p['hold']], $holdRank[$hold])) $score += 3 - abs($holdRank[$p['hold']] - $holdRank[$hold]) * 1.5;
            // Thin hair: avoid heavy shine products.
            if ($hair === 'thin' && $p['finish'] === 'shine') $score -= 1;
            $p['_score'] = $score;
        }
        unset($p);
        usort($products, fn($a, $b) => $b['_score'] <=> $a['_score'] ?: (int)$b['sold_count'] <=> (int)$a['sold_count']);
        return array_slice(array_filter($products, fn($p) => $p['_score'] > 0), 0, $limit);
    }
}
