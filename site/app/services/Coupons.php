<?php
declare(strict_types=1);

final class Coupons
{
    /**
     * @return array{ok:bool, discount?:int, coupon?:array, error?:string}
     */
    public static function check(?string $code, ?int $userId, string $scope, int $amount, bool $lock = false): array
    {
        $code = strtoupper(trim(en_digits((string)$code)));
        if ($code === '') return ['ok' => false, 'error' => 'کد تخفیف را وارد کنید.'];
        // $lock: called inside the order/booking transaction -> lock the row so usage limits hold under concurrency.
        $c = DB::one('SELECT * FROM coupons WHERE code=?' . ($lock ? ' FOR UPDATE' : ''), [$code]);
        if (!$c || !(int)$c['active']) return ['ok' => false, 'error' => 'این کد تخفیف معتبر نیست.'];
        if ($c['scope'] !== 'all' && $c['scope'] !== $scope) {
            return ['ok' => false, 'error' => $c['scope'] === 'shop' ? 'این کد فقط برای خرید از فروشگاه است.' : 'این کد فقط برای رزرو نوبت است.'];
        }
        $now = now();
        if ($c['starts_at'] && $c['starts_at'] > $now) return ['ok' => false, 'error' => 'زمان استفاده از این کد هنوز نرسیده.'];
        if ($c['ends_at'] && $c['ends_at'] < $now) return ['ok' => false, 'error' => 'مهلت این کد تمام شده.'];
        if ($c['user_id'] && (int)$c['user_id'] !== (int)$userId) return ['ok' => false, 'error' => 'این کد مخصوص حساب دیگری است.'];
        if ($c['usage_limit'] !== null && (int)$c['used_count'] >= (int)$c['usage_limit']) return ['ok' => false, 'error' => 'ظرفیت این کد تمام شده.'];
        if ($amount < (int)$c['min_amount']) return ['ok' => false, 'error' => 'حداقل مبلغ برای این کد ' . money($c['min_amount']) . ' است.'];
        if ($userId && $c['per_user_limit'] !== null) {
            $used = (int)DB::val('SELECT COUNT(*) FROM coupon_uses WHERE coupon_id=? AND user_id=?', [$c['id'], $userId]);
            if ($used >= (int)$c['per_user_limit']) return ['ok' => false, 'error' => 'قبلا از این کد استفاده کرده‌اید.'];
        }
        $d = $c['type'] === 'percent' ? (int)floor($amount * (int)$c['value'] / 100) : (int)$c['value'];
        if ($c['max_discount'] !== null && (int)$c['max_discount'] > 0) $d = min($d, (int)$c['max_discount']);
        $d = max(0, min($d, $amount));
        return ['ok' => true, 'discount' => $d, 'coupon' => $c];
    }

    public static function use(int $couponId, int $userId, string $refType, int $refId, int $amount): void
    {
        DB::insert('coupon_uses', ['coupon_id' => $couponId, 'user_id' => $userId, 'ref_type' => $refType, 'ref_id' => $refId, 'amount' => $amount, 'created_at' => now()]);
        DB::run('UPDATE coupons SET used_count=used_count+1 WHERE id=?', [$couponId]);
    }

    public static function release(string $refType, int $refId): void
    {
        foreach (DB::all('SELECT * FROM coupon_uses WHERE ref_type=? AND ref_id=?', [$refType, $refId]) as $u) {
            DB::run('UPDATE coupons SET used_count=GREATEST(used_count-1,0) WHERE id=?', [$u['coupon_id']]);
            DB::delete('coupon_uses', (int)$u['id']);
        }
    }

    /** Personal one-time coupon (birthday, prescription). */
    public static function personal(int $userId, int $pct, string $scope, int $validHours, string $title, string $prefix = 'P'): array
    {
        do {
            $code = $prefix . random_code(6);
        } while (DB::val('SELECT id FROM coupons WHERE code=?', [$code]));
        $id = DB::insert('coupons', [
            'code' => $code, 'title' => $title, 'type' => 'percent', 'value' => $pct, 'scope' => $scope,
            'user_id' => $userId, 'usage_limit' => 1, 'per_user_limit' => 1,
            'starts_at' => now(), 'ends_at' => date('Y-m-d H:i:s', time() + $validHours * 3600),
            'active' => 1, 'created_at' => now(),
        ]);
        return DB::find('coupons', $id);
    }
}
