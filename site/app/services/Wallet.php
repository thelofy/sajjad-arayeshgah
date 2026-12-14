<?php
declare(strict_types=1);

/**
 * Two balances per customer:
 *  - main: refunds, gift cards, referral bonus. Spendable on bookings and the shop.
 *  - shop: cashback from services. Spendable only in the shop (cross-sell).
 */
final class Wallet
{
    public static function balance(int $userId, string $wallet = 'main'): int
    {
        $col = $wallet === 'shop' ? 'shop_credit' : 'wallet_balance';
        return (int)DB::val("SELECT $col FROM users WHERE id=?", [$userId]);
    }

    /** Positive amount = credit, negative = debit. Throws if balance would go negative. */
    public static function move(int $userId, int $amount, string $reason, string $wallet = 'main', ?string $refType = null, ?int $refId = null, ?int $by = null): int
    {
        if ($amount === 0) return self::balance($userId, $wallet);
        $col = $wallet === 'shop' ? 'shop_credit' : 'wallet_balance';
        return DB::tx(function () use ($userId, $amount, $reason, $wallet, $refType, $refId, $by, $col) {
            $cur = (int)DB::val("SELECT $col FROM users WHERE id=? FOR UPDATE", [$userId]);
            $new = $cur + $amount;
            if ($new < 0) throw new RuntimeException('موجودی کیف پول کافی نیست.');
            DB::run("UPDATE users SET $col=? WHERE id=?", [$new, $userId]);
            DB::insert('wallet_tx', [
                'user_id' => $userId, 'wallet' => $wallet, 'amount' => $amount, 'balance_after' => $new,
                'reason' => mb_substr($reason, 0, 255), 'ref_type' => $refType, 'ref_id' => $refId,
                'created_by' => $by, 'created_at' => now(),
            ]);
            return $new;
        });
    }
}
