<?php
declare(strict_types=1);

final class Orders
{
    public static function newCode(): string
    {
        do {
            $c = 'S' . random_code(7);
        } while (DB::val('SELECT id FROM orders WHERE code=?', [$c]));
        return $c;
    }

    public static function unitPrice(array $p): int
    {
        return ($p['sale_price'] !== null && (int)$p['sale_price'] > 0 && (int)$p['sale_price'] < (int)$p['price']) ? (int)$p['sale_price'] : (int)$p['price'];
    }

    public static function shippingCost(string $method, int $subtotal, string $city = ''): int
    {
        if ($method === 'pickup') return 0;
        $free = Settings::int('free_shipping_over', 0);
        if ($free > 0 && $subtotal >= $free) return 0;
        return $method === 'courier' ? Settings::int('shipping_courier') : Settings::int('shipping_post');
    }

    public static function courierAllowed(string $city): bool
    {
        $cities = array_filter(array_map('trim', preg_split('/[,،]/u', (string)Settings::get('courier_cities'))));
        return $city !== '' && in_array(trim($city), $cities, true);
    }

    /**
     * Checkout from the cart.
     * $in: fulfillment, recipient_name, recipient_mobile, province, city, address, postal_code, note,
     *      coupon, use_credit, use_wallet, booking_id (pickup at appointment)
     * @return array{ok:bool, error?:string, order?:array, pay?:int}
     */
    public static function checkout(array $user, array $lines, array $in): array
    {
        $lines = array_filter($lines, fn($l) => $l['qty'] > 0);
        if (!$lines) return ['ok' => false, 'error' => 'سبد خرید خالی است.'];
        return DB::tx(function () use ($user, $lines, $in) {
            // Lock product rows and re-check stock.
            $ids = array_map(fn($l) => (int)$l['product']['id'], $lines);
            $fresh = [];
            foreach (DB::all('SELECT * FROM products WHERE id IN (' . DB::in($ids) . ') FOR UPDATE', $ids) as $p) $fresh[(int)$p['id']] = $p;
            $subtotal = 0;
            $items = [];
            foreach ($lines as $l) {
                $p = $fresh[(int)$l['product']['id']] ?? null;
                if (!$p || !(int)$p['active']) return ['ok' => false, 'error' => 'محصول «' . $l['product']['name'] . '» دیگر موجود نیست.'];
                if ((int)$p['stock'] < $l['qty']) return ['ok' => false, 'error' => 'موجودی «' . $p['name'] . '» کافی نیست.'];
                $price = self::unitPrice($p);
                $subtotal += $price * $l['qty'];
                $items[] = ['product_id' => (int)$p['id'], 'name' => $p['name'], 'price' => $price, 'qty' => $l['qty']];
            }
            $method = in_array($in['fulfillment'] ?? '', ['post', 'courier', 'pickup'], true) ? $in['fulfillment'] : 'post';
            if ($method === 'courier' && !self::courierAllowed((string)($in['city'] ?? ''))) return ['ok' => false, 'error' => 'ارسال با پیک فقط در شهرهای مشخص شده ممکن است.'];

            // Membership shop discount
            $discount = 0;
            $m = BookingService::activeMembership((int)$user['id']);
            if ($m && (int)$m['shop_discount_pct'] > 0) $discount += (int)floor($subtotal * (int)$m['shop_discount_pct'] / 100);
            $coupon = null;
            if (!empty($in['coupon'])) {
                $c = Coupons::check((string)$in['coupon'], (int)$user['id'], 'shop', $subtotal - $discount, true);
                if (!$c['ok']) return ['ok' => false, 'error' => $c['error']];
                $discount += (int)$c['discount'];
                $coupon = $c['coupon'];
            }
            $shipping = self::shippingCost($method, $subtotal, (string)($in['city'] ?? ''));
            $due = max(0, $subtotal - $discount) + $shipping;

            $u = DB::one('SELECT * FROM users WHERE id=? FOR UPDATE', [$user['id']]);
            $credit = !empty($in['use_credit']) ? min((int)$u['shop_credit'], max(0, $subtotal - $discount)) : 0;
            // The gateway takes at least 1,000 Toman: never leave a smaller remainder for it.
            if ($credit > 0 && $due - $credit > 0 && $due - $credit < 1000) $credit = max(0, $due - 1000);
            $due -= $credit;
            $wallet = !empty($in['use_wallet']) ? min((int)$u['wallet_balance'], $due) : 0;
            if ($wallet > 0 && $due - $wallet > 0 && $due - $wallet < 1000) $wallet = max(0, $due - 1000);
            $due -= $wallet;

            // Prescription attribution: coupon created by a barber's care note.
            $staffId = null;
            if ($coupon) $staffId = DB::val('SELECT staff_id FROM prescriptions WHERE coupon_id=?', [$coupon['id']]) ?: null;
            if (!$staffId && !empty($_SESSION['cart_rx_staff']) && ($_SESSION['cart_rx_at'] ?? 0) > time() - 6 * 3600) $staffId = (int)$_SESSION['cart_rx_staff']; // a chair QR credits the barber for a few hours only

            $id = DB::insert('orders', [
                'code' => self::newCode(),
                'user_id' => (int)$user['id'],
                'status' => 'awaiting_payment',
                'fulfillment' => $method,
                'booking_id' => !empty($in['booking_id']) ? (int)$in['booking_id'] : null,
                'staff_id' => $staffId,
                'recipient_name' => mb_substr((string)($in['recipient_name'] ?? $u['name']), 0, 100),
                'recipient_mobile' => normalize_mobile((string)($in['recipient_mobile'] ?? '')) ?: $u['mobile'],
                'province' => mb_substr((string)($in['province'] ?? ''), 0, 60) ?: null,
                'city' => mb_substr((string)($in['city'] ?? ''), 0, 60) ?: null,
                'address' => mb_substr((string)($in['address'] ?? ''), 0, 400) ?: null,
                'postal_code' => mb_substr(en_digits((string)($in['postal_code'] ?? '')), 0, 15) ?: null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'shipping' => $shipping,
                'credit_used' => $credit,
                'wallet_used' => $wallet,
                'total' => $due,
                'coupon_id' => $coupon['id'] ?? null,
                'note' => mb_substr((string)($in['note'] ?? ''), 0, 500) ?: null,
                'created_at' => now(),
            ]);
            foreach ($items as $it) DB::insert('order_items', ['order_id' => $id] + $it);
            if ($credit > 0) Wallet::move((int)$u['id'], -$credit, 'خرید فروشگاه (اعتبار کش‌بک)', 'shop', 'order', $id);
            if ($wallet > 0) Wallet::move((int)$u['id'], -$wallet, 'خرید فروشگاه', 'main', 'order', $id);
            if ($coupon) Coupons::use((int)$coupon['id'], (int)$u['id'], 'order', $id, (int)($c['discount'] ?? 0));
            // Reserve stock now; released if payment never arrives (cron) or cancelled.
            self::reduceStock($id);
            $order = DB::find('orders', $id);
            if ($due === 0) {
                self::markPaid($order);
                $order = DB::find('orders', $id);
            }
            return ['ok' => true, 'order' => $order, 'pay' => $due];
        });
    }

    /** Pickup order reserved for an appointment, paid at the salon. */
    public static function createPickup(int $userId, int $bookingId, array $lines, ?int $staffId = null): ?int
    {
        $ids = array_keys($lines);
        if (!$ids) return null;
        $prods = DB::all('SELECT * FROM products WHERE id IN (' . DB::in($ids) . ') AND active=1 AND stock>0 FOR UPDATE', $ids);
        if (!$prods) return null;
        $existing = DB::one("SELECT * FROM orders WHERE booking_id=? AND fulfillment='pickup' AND status='processing'", [$bookingId]);
        $id = $existing ? (int)$existing['id'] : DB::insert('orders', [
            'code' => self::newCode(), 'user_id' => $userId, 'status' => 'processing', 'fulfillment' => 'pickup',
            'booking_id' => $bookingId, 'staff_id' => $staffId, 'note' => 'تحویل و پرداخت در سالن هنگام نوبت', 'created_at' => now(),
        ]);
        foreach ($prods as $p) {
            $qty = max(1, min((int)$lines[$p['id']], (int)$p['stock']));
            $price = self::unitPrice($p);
            $row = DB::one('SELECT id FROM order_items WHERE order_id=? AND product_id=?', [$id, $p['id']]);
            if ($row) DB::run('UPDATE order_items SET qty=qty+? WHERE id=?', [$qty, $row['id']]);
            else DB::insert('order_items', ['order_id' => $id, 'product_id' => $p['id'], 'name' => $p['name'], 'price' => $price, 'qty' => $qty]);
            DB::run('UPDATE products SET stock=stock-? WHERE id=?', [$qty, $p['id']]);
        }
        $sum = (int)DB::val('SELECT SUM(price*qty) FROM order_items WHERE order_id=?', [$id]);
        DB::update('orders', ['subtotal' => $sum, 'total' => $sum, 'stock_reduced' => 1, 'updated_at' => now()], 'id=?', [$id]);
        return $id;
    }

    public static function reduceStock(int $orderId): void
    {
        $o = DB::find('orders', $orderId);
        if (!$o || (int)$o['stock_reduced']) return;
        foreach (DB::all('SELECT * FROM order_items WHERE order_id=?', [$orderId]) as $it) {
            DB::run('UPDATE products SET stock=GREATEST(stock-?,0) WHERE id=?', [$it['qty'], $it['product_id']]);
        }
        DB::update('orders', ['stock_reduced' => 1], 'id=?', [$orderId]);
    }

    public static function restoreStock(int $orderId): void
    {
        $o = DB::find('orders', $orderId);
        if (!$o || !(int)$o['stock_reduced']) return;
        foreach (DB::all('SELECT * FROM order_items WHERE order_id=?', [$orderId]) as $it) {
            DB::run('UPDATE products SET stock=stock+? WHERE id=?', [$it['qty'], $it['product_id']]);
        }
        DB::update('orders', ['stock_reduced' => 0], 'id=?', [$orderId]);
    }

    /** @return bool false when the order was no longer waiting for payment */
    public static function markPaid(array $o): bool
    {
        $done = DB::tx(function () use ($o) {
            $o = DB::one('SELECT * FROM orders WHERE id=? FOR UPDATE', [$o['id']]);
            if ($o['status'] !== 'awaiting_payment') return false;
            DB::update('orders', ['status' => 'paid', 'paid_at' => now(), 'updated_at' => now()], 'id=?', [$o['id']]);
            self::reduceStock((int)$o['id']);
            foreach (DB::all('SELECT * FROM order_items WHERE order_id=?', [$o['id']]) as $it) {
                DB::run('UPDATE products SET sold_count=sold_count+? WHERE id=?', [$it['qty'], $it['product_id']]);
            }
            self::commission($o);
            return true;
        });
        if (!$done) return false;
        $o = DB::find('orders', (int)$o['id']);
        $u = DB::find('users', (int)$o['user_id']);
        $amount = money((int)$o['total'] + (int)$o['wallet_used'] + (int)$o['credit_used']);
        Sms::template($u['mobile'], 'order_paid', ['name' => $u['name'] ?: 'مشتری', 'code' => $o['code'], 'amount' => $amount]);
        Sms::notifyAdmin('admin_new_order', ['name' => $u['name'] ?: $u['mobile'], 'code' => $o['code'], 'amount' => $amount]);
        return true;
    }

    /** Barber commission on product sales they prescribed. */
    public static function commission(array $o): void
    {
        if (!$o['staff_id']) return;
        $st = DB::find('staff', (int)$o['staff_id']);
        if (!$st || (float)$st['commission_product_pct'] <= 0) return;
        $base = max(0, (int)$o['subtotal'] - (int)$o['discount']);
        DB::run('INSERT IGNORE INTO commissions (staff_id, source, ref_id, base_amount, amount, created_at) VALUES (?,?,?,?,?,?)', [
            $st['id'], 'product', $o['id'], $base, (int)floor($base * (float)$st['commission_product_pct'] / 100), now(),
        ]);
    }

    public static function cancel(array $o, string $reason = '', bool $refundToWallet = true): void
    {
        DB::tx(function () use ($o, $reason, $refundToWallet) {
            $o = DB::one('SELECT * FROM orders WHERE id=? FOR UPDATE', [$o['id']]);
            if (in_array($o['status'], ['cancelled', 'refunded', 'delivered'], true)) return;
            $wasPaid = !empty($o['paid_at']);
            self::restoreStock((int)$o['id']);
            if ((int)$o['credit_used'] > 0) Wallet::move((int)$o['user_id'], (int)$o['credit_used'], 'بازگشت اعتبار سفارش ' . $o['code'], 'shop', 'order', (int)$o['id']);
            if ((int)$o['wallet_used'] > 0) Wallet::move((int)$o['user_id'], (int)$o['wallet_used'], 'بازگشت کیف پول سفارش ' . $o['code'], 'main', 'order', (int)$o['id']);
            if ($wasPaid && $refundToWallet && (int)$o['total'] > 0) {
                Wallet::move((int)$o['user_id'], (int)$o['total'], 'بازپرداخت سفارش ' . $o['code'], 'main', 'order', (int)$o['id']);
            }
            Coupons::release('order', (int)$o['id']);
            DB::run("DELETE FROM commissions WHERE source='product' AND ref_id=? AND status='pending'", [$o['id']]);
            DB::update('orders', ['status' => $o['paid_at'] ? 'refunded' : 'cancelled', 'admin_note' => mb_substr($reason, 0, 500) ?: $o['admin_note'], 'updated_at' => now()], 'id=?', [$o['id']]);
        });
    }

    public static function items(int $orderId): array
    {
        return DB::all('SELECT oi.*, p.slug, p.image FROM order_items oi LEFT JOIN products p ON p.id=oi.product_id WHERE oi.order_id=?', [$orderId]);
    }

    /** Price of a product for display. */
    public static function priceHtml(array $p): string
    {
        $sale = self::unitPrice($p);
        if ($sale < (int)$p['price']) {
            return '<span class="price"><del>' . money($p['price'], false) . '</del> ' . money($sale) . '</span>';
        }
        return '<span class="price">' . money($p['price']) . '</span>';
    }
}
