<?php
declare(strict_types=1);

/** Starts gateway payments and applies verified results to bookings, orders, gift cards, memberships and wallet top-ups. */
final class Payments
{
    public const PURPOSES = ['booking', 'order', 'giftcard', 'membership', 'wallet'];

    /** @return array{ok:bool, url?:string, error?:string} */
    public static function start(string $purpose, int $refId, int $amount, ?array $user, string $description): array
    {
        if (!in_array($purpose, self::PURPOSES, true) || $amount < 1000) return ['ok' => false, 'error' => 'مبلغ پرداخت نامعتبر است.'];
        $zp = new Zarinpal();
        if (!$zp->configured()) return ['ok' => false, 'error' => 'درگاه پرداخت هنوز تنظیم نشده است. لطفا با سالن تماس بگیرید.'];
        $pid = DB::insert('payments', [
            'user_id' => $user['id'] ?? null, 'purpose' => $purpose, 'ref_id' => $refId, 'amount' => $amount,
            'gateway' => 'zarinpal', 'status' => 'init', 'ip' => client_ip(), 'created_at' => now(),
        ]);
        $r = $zp->request($amount, abs_url('payment/callback', ['pid' => $pid]), $description, $user['mobile'] ?? null);
        if (!$r['ok']) {
            DB::update('payments', ['status' => 'failed', 'message' => mb_substr((string)$r['error'], 0, 255)], 'id=?', [$pid]);
            return ['ok' => false, 'error' => $r['error']];
        }
        DB::update('payments', ['authority' => $r['authority']], 'id=?', [$pid]);
        if ($purpose === 'booking') {
            // Bank pages (Shaparak OTP, 2FA) take time: keep the chair for at least 20 more minutes.
            $b = DB::find('bookings', $refId);
            $until = date('Y-m-d H:i:s', time() + 20 * 60);
            if ($b) DB::run("UPDATE bookings SET hold_expires_at=GREATEST(COALESCE(hold_expires_at, ?), ?) WHERE status='awaiting_payment' AND (id=? OR (group_code IS NOT NULL AND group_code=?))", [$until, $until, $b['id'], (string)$b['group_code']]);
        }
        return ['ok' => true, 'url' => $r['url']];
    }

    /**
     * Handles the gateway return. Idempotent: a payment is applied once.
     * @return array{ok:bool, payment:?array, message:string, redirect:string}
     */
    public static function callback(int $pid, string $authority, string $status): array
    {
        $p = DB::find('payments', $pid);
        if (!$p || !hash_equals((string)$p['authority'], $authority)) {
            return ['ok' => false, 'payment' => null, 'message' => 'اطلاعات پرداخت پیدا نشد.', 'redirect' => url('/')];
        }
        $redirect = self::redirectFor($p);
        if ($p['status'] === 'paid') return ['ok' => true, 'payment' => $p, 'message' => 'این پرداخت قبلا تایید شده است.', 'redirect' => $redirect];
        if ($status !== 'OK') {
            DB::update('payments', ['status' => 'cancelled', 'message' => 'انصراف کاربر'], 'id=?', [$pid]);
            return ['ok' => false, 'payment' => $p, 'message' => 'پرداخت انجام نشد یا لغو شد.', 'redirect' => $redirect];
        }
        $v = (new Zarinpal())->verify($authority, (int)$p['amount']);
        if (!$v['ok']) {
            DB::update('payments', ['status' => 'failed', 'message' => mb_substr((string)$v['error'], 0, 255)], 'id=?', [$pid]);
            return ['ok' => false, 'payment' => $p, 'message' => (string)$v['error'], 'redirect' => $redirect];
        }
        $applied = DB::tx(function () use ($pid, $v) {
            $p = DB::one('SELECT * FROM payments WHERE id=? FOR UPDATE', [$pid]);
            if ($p['status'] === 'paid') return false;
            DB::update('payments', ['status' => 'paid', 'ref_code' => $v['ref_id'], 'card_pan' => $v['card_pan'], 'verified_at' => now(), 'message' => null], 'id=?', [$pid]);
            return true;
        });
        $p = DB::find('payments', $pid);
        $toWallet = $applied ? self::apply($p) : 0;
        $msg = 'پرداخت با موفقیت انجام شد. کد پیگیری: ' . fa_digits($v['ref_id']);
        if ($toWallet > 0) {
            $msg .= $toWallet >= (int)$p['amount']
                ? ' این مورد دیگر در انتظار پرداخت نبود (مثلا مهلت نگه‌داری تمام شده بود)، پس ' . money($toWallet) . ' به کیف پول شما اضافه شد و برای نوبت یا خرید بعدی قابل استفاده است.'
                : ' ' . money($toWallet) . ' اضافه پرداخت به کیف پول شما اضافه شد.';
            $redirect = url('account/wallet');
        }
        return ['ok' => true, 'payment' => $p, 'message' => $msg, 'redirect' => $redirect, 'to_wallet' => $toWallet];
    }

    /**
     * Applies a verified payment. Whatever could not be used (a late, duplicate or over-payment, or one for
     * something already cancelled) is credited to the customer's wallet, so money never disappears.
     * @return int the amount credited to the wallet
     */
    private static function apply(array $p): int
    {
        $amount = (int)$p['amount'];
        $used = 0;
        $userId = $p['user_id'] ? (int)$p['user_id'] : null;
        $label = 'پرداخت';
        switch ($p['purpose']) {
            case 'booking':
                $b = DB::find('bookings', (int)$p['ref_id']);
                if (!$b) break;
                $userId ??= $b['user_id'] ? (int)$b['user_id'] : null;
                $label = 'پرداخت نوبت ' . $b['code'];
                $used = BookingService::applyPayment($b, $amount);
                break;
            case 'order':
                $o = DB::find('orders', (int)$p['ref_id']);
                if (!$o) break;
                $userId ??= (int)$o['user_id'];
                $label = 'پرداخت سفارش ' . $o['code'];
                if ($amount === (int)$o['total'] && Orders::markPaid($o)) $used = $amount;
                break;
            case 'giftcard':
                $g = DB::find('gift_cards', (int)$p['ref_id']);
                $userId ??= $g && $g['buyer_id'] ? (int)$g['buyer_id'] : null;
                $label = 'پرداخت کارت هدیه';
                if ($g && $amount === (int)$g['amount'] && Extras::activateGiftCard((int)$g['id'])) $used = $amount;
                break;
            case 'membership':
                $m = DB::find('memberships', (int)$p['ref_id']);
                $userId ??= $m ? (int)$m['user_id'] : null;
                $label = 'پرداخت اشتراک';
                if ($m && $amount === (int)$m['price'] && Extras::activateMembership((int)$m['id'])) $used = $amount;
                break;
            case 'wallet':
                if ($userId) Wallet::move($userId, $amount, 'افزایش موجودی', 'main', 'payment', (int)$p['id']);
                return 0;
        }
        $left = $amount - $used;
        if ($left <= 0) return 0;
        if (!$userId) {
            Logger::error('payment #' . $p['id'] . ': ' . $left . ' Toman could not be applied and has no customer to credit');
            log_activity('payment.unapplied', 'payment #' . $p['id'] . ' amount ' . $left);
            return 0;
        }
        Wallet::move($userId, $left, $label . ' (برگشت به کیف پول)', 'main', 'payment', (int)$p['id']);
        log_activity('payment.to_wallet', 'payment #' . $p['id'] . ' ' . $left . ' -> wallet of user #' . $userId);
        return $left;
    }

    private static function redirectFor(array $p): string
    {
        return match ($p['purpose']) {
            'booking' => url('booking/done/' . (DB::val('SELECT code FROM bookings WHERE id=?', [$p['ref_id']]) ?: '')),
            'order' => url('account/orders/' . (DB::val('SELECT code FROM orders WHERE id=?', [$p['ref_id']]) ?: '')),
            'giftcard' => url('gift/done/' . (DB::val('SELECT code FROM gift_cards WHERE id=?', [$p['ref_id']]) ?: '')),
            'membership' => url('account/club'),
            default => url('account/wallet'),
        };
    }
}
