<?php
declare(strict_types=1);

final class ShopController
{
    private function guard(): void
    {
        if (!Settings::bool('shop_enabled')) abort(404);
    }

    public function index(): void
    {
        $this->guard();
        $cat = (string)input('cat', '');
        $q = mb_substr(trim((string)input('q', '')), 0, 60);
        $sort = (string)input('sort', 'popular');
        $where = ['p.active=1'];
        $params = [];
        $category = null;
        if ($cat !== '') {
            $category = DB::one('SELECT * FROM product_categories WHERE slug=? AND active=1', [$cat]);
            if ($category) { $where[] = 'p.category_id=?'; $params[] = (int)$category['id']; }
        }
        if ($q !== '') { $where[] = '(p.name LIKE ? OR p.short_desc LIKE ? OR p.brand LIKE ?)'; $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%'; array_push($params, $like, $like, $like); }
        $order = match ($sort) { 'new' => 'p.id DESC', 'cheap' => 'COALESCE(NULLIF(p.sale_price,0), p.price) ASC', 'expensive' => 'COALESCE(NULLIF(p.sale_price,0), p.price) DESC', default => 'p.featured DESC, p.sold_count DESC, p.id DESC' };
        $pg = paginate('SELECT COUNT(*) FROM products p WHERE ' . implode(' AND ', $where), $params, 16);
        $products = DB::all('SELECT p.* FROM products p WHERE ' . implode(' AND ', $where) . " ORDER BY (p.stock>0) DESC, $order LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);
        View::render('shop/index', [
            'pageTitle' => $category ? $category['name'] : 'فروشگاه', 'products' => $products, 'cats' => DB::all('SELECT * FROM product_categories WHERE active=1 ORDER BY sort'),
            'cat' => $cat, 'q' => $q, 'sort' => $sort, 'pg' => $pg, 'navCurrent' => 'shop',
        ]);
    }

    public function product(string $slug): void
    {
        $this->guard();
        $p = DB::one('SELECT p.*, c.name cname, c.slug cslug FROM products p LEFT JOIN product_categories c ON c.id=p.category_id WHERE p.slug=? AND p.active=1', [$slug]);
        if (!$p) abort(404);
        $related = DB::all('SELECT * FROM products WHERE active=1 AND id<>? AND category_id<=>? ORDER BY sold_count DESC LIMIT 4', [$p['id'], $p['category_id']]);
        if (count($related) < 4) $related = array_merge($related, DB::all('SELECT * FROM products WHERE active=1 AND id<>? AND category_id<>? ORDER BY featured DESC LIMIT ' . (4 - count($related)), [$p['id'], (int)$p['category_id']]));
        $reviews = DB::all("SELECT r.*, u.name uname FROM reviews r JOIN users u ON u.id=r.user_id WHERE r.product_id=? AND r.status='approved' ORDER BY r.id DESC LIMIT 10", [$p['id']]);
        View::render('shop/product', ['pageTitle' => $p['name'], 'p' => $p, 'related' => $related, 'reviews' => $reviews, 'navCurrent' => 'shop', 'metaDesc' => $p['short_desc'], 'ogImage' => upload_url($p['image'])]);
    }

    public function quiz(): void
    {
        $this->guard();
        $hair = (string)input('hair', '');
        $finish = (string)input('finish', '');
        $hold = (string)input('hold', '');
        $results = null;
        if (isset(Extras::QUIZ['hair']['options'][$hair], Extras::QUIZ['finish']['options'][$finish], Extras::QUIZ['hold']['options'][$hold])) {
            $results = Extras::quizResults($hair, $finish, $hold);
        }
        View::render('shop/quiz', ['pageTitle' => 'کدام حالت‌دهنده برای موی من؟', 'results' => $results, 'hair' => $hair, 'finish' => $finish, 'hold' => $hold, 'navCurrent' => 'shop']);
    }

    public function cart(): void
    {
        $this->guard();
        $lines = cart()->lines();
        $sub = array_sum(array_column($lines, 'total'));
        View::render('shop/cart', ['pageTitle' => 'سبد خرید', 'lines' => $lines, 'subtotal' => $sub, 'noindex' => true, 'navCurrent' => 'shop']);
    }

    public function add(): void
    {
        $this->guard();
        $id = input_int('product_id');
        $qty = max(1, min(10, input_int('qty', 1)));
        $p = DB::one('SELECT * FROM products WHERE id=? AND active=1', [$id]);
        if (!$p || (int)$p['stock'] <= 0) {
            if (wants_json()) json_out(['ok' => false, 'error' => 'این محصول موجود نیست.'], 422);
            flash('error', 'این محصول موجود نیست.');
            back();
        }
        cart()->add($id, $qty);
        if (wants_json()) json_out(['ok' => true, 'count' => cart()->count(), 'message' => '«' . $p['name'] . '» به سبد اضافه شد.']);
        flash('ok', '«' . $p['name'] . '» به سبد اضافه شد.');
        redirect(input('go') === 'cart' ? url('cart') : url('product/' . $p['slug']));
    }

    public function update(): void
    {
        foreach ((array)($_POST['qty'] ?? []) as $pid => $q) cart()->set((int)$pid, max(0, min(20, (int)en_digits((string)$q))));
        if ($rm = input_int('remove')) cart()->set($rm, 0);
        redirect(url(input('next') === 'checkout' ? 'checkout' : 'cart'));
    }

    public function coupon(): void
    {
        $code = strtoupper(trim(en_digits((string)input('coupon', ''))));
        if ($code === '') { unset($_SESSION['cart_coupon']); redirect(url('checkout')); }
        if (!RateLimiter::hit('coupon|' . client_ip(), 20, 600)) { flash('error', 'تلاش زیاد؛ کمی بعد امتحان کنید.'); redirect(url('checkout')); }
        $c = Coupons::check($code, Auth::id(), 'shop', cart()->subtotal());
        if ($c['ok']) { $_SESSION['cart_coupon'] = $code; flash('ok', 'کد تخفیف اعمال شد.'); }
        else { unset($_SESSION['cart_coupon']); flash('error', $c['error']); }
        redirect(url('checkout'));
    }

    public function checkout(): void
    {
        $this->guard();
        $u = Auth::requireCustomer();
        $lines = cart()->lines();
        if (!$lines) { flash('error', 'سبد خرید خالی است.'); redirect(url('shop')); }
        $sub = array_sum(array_column($lines, 'total'));
        $coupon = null;
        if (!empty($_SESSION['cart_coupon'])) {
            $c = Coupons::check($_SESSION['cart_coupon'], (int)$u['id'], 'shop', $sub);
            if ($c['ok']) $coupon = $c; else unset($_SESSION['cart_coupon']);
        }
        $last = DB::one("SELECT * FROM orders WHERE user_id=? AND fulfillment<>'pickup' AND address IS NOT NULL ORDER BY id DESC LIMIT 1", [$u['id']]);
        $upcoming = DB::all("SELECT * FROM bookings WHERE user_id=? AND start_at > ? AND status IN ('confirmed','pending') AND guest_name IS NULL ORDER BY start_at LIMIT 3", [$u['id'], now()]);
        $m = BookingService::activeMembership((int)$u['id']);
        View::render('shop/checkout', [
            'pageTitle' => 'تکمیل خرید', 'u' => $u, 'lines' => $lines, 'subtotal' => $sub, 'coupon' => $coupon, 'last' => $last,
            'upcoming' => $upcoming, 'memberPct' => $m ? (int)$m['shop_discount_pct'] : 0, 'noindex' => true, 'hideBar' => true,
            'courierCities' => (string)Settings::get('courier_cities'),
        ]);
    }

    public function placeOrder(): void
    {
        $this->guard();
        $u = Auth::requireCustomer();
        if (!RateLimiter::hit('order|' . $u['id'], 10, 3600)) { flash('error', 'تعداد سفارش زیاد است؛ کمی بعد امتحان کنید.'); redirect(url('checkout')); }
        $method = (string)input('fulfillment', 'post');
        $rules = ['fulfillment' => 'required|in:post,courier,pickup', 'note' => 'max:500'];
        if ($method !== 'pickup') {
            $rules += ['recipient_name' => 'required|max:100', 'recipient_mobile' => 'required|mobile', 'province' => 'required|max:60', 'city' => 'required|max:60', 'address' => 'required|min:10|max:400', 'postal_code' => 'required|postal'];
        }
        $v = Validator::make($_POST, $rules, ['recipient_name' => 'نام گیرنده', 'recipient_mobile' => 'موبایل گیرنده', 'province' => 'استان', 'city' => 'شهر', 'address' => 'آدرس', 'postal_code' => 'کد پستی', 'fulfillment' => 'روش ارسال', 'note' => 'توضیحات']);
        if ($v->fails()) { keep_old($_POST); flash('error', $v->first()); redirect(url('checkout')); }
        $bookingId = null;
        if ($method === 'pickup' && ($bid = input_int('booking_id'))) {
            $bookingId = DB::val("SELECT id FROM bookings WHERE id=? AND user_id=? AND start_at > ? AND status IN ('confirmed','pending')", [$bid, $u['id'], now()]) ?: null;
        }
        $res = Orders::checkout($u, cart()->lines(), $v->data + [
            'coupon' => $_SESSION['cart_coupon'] ?? null,
            'use_credit' => !empty($_POST['use_credit']),
            'use_wallet' => !empty($_POST['use_wallet']),
            'booking_id' => $bookingId,
        ]);
        if (!$res['ok']) { keep_old($_POST); flash('error', $res['error']); redirect(url('checkout')); }
        clear_old();
        cart()->clear();
        $o = $res['order'];
        log_activity('order.create', $o['code']);
        if ($res['pay'] > 0) {
            $r = Payments::start('order', (int)$o['id'], (int)$res['pay'], $u, 'سفارش ' . $o['code']);
            if ($r['ok']) redirect($r['url']);
            flash('error', $r['error']);
        } else {
            flash('ok', 'سفارش ثبت و پرداخت شد.');
        }
        redirect(url('account/orders/' . $o['code']));
    }

    /** Barber's care prescription page (from SMS). */
    public function prescription(string $token): void
    {
        $rx = Extras::prescriptionFromToken($token);
        if (!$rx) abort(404);
        $ids = array_filter(array_map('intval', explode(',', $rx['product_ids'])));
        $products = $ids ? DB::all('SELECT * FROM products WHERE id IN (' . DB::in($ids) . ') AND active=1', $ids) : [];
        $coupon = DB::find('coupons', (int)$rx['coupon_id']);
        $staff = DB::find('staff', (int)$rx['staff_id']);
        $_SESSION['cart_rx_staff'] = (int)$rx['staff_id']; $_SESSION['cart_rx_at'] = time();
        if ($coupon && $coupon['ends_at'] > now()) $_SESSION['cart_coupon'] = $coupon['code'];
        View::render('shop/prescription', ['pageTitle' => 'نسخه مراقبتی ' . ($staff['name'] ?? ''), 'products' => $products, 'coupon' => $coupon, 'staff' => $staff, 'noindex' => true]);
    }

    /** QR code on the chair's mirror. */
    public function chair(string $token): void
    {
        $chair = DB::one('SELECT * FROM chairs WHERE token=?', [strtolower($token)]);
        if (!$chair) abort(404);
        $staff = $chair['staff_id'] ? DB::find('staff', (int)$chair['staff_id']) : null;
        $products = DB::all('SELECT * FROM products WHERE active=1 AND stock>0 ORDER BY featured DESC, sold_count DESC LIMIT 12');
        $today = null;
        if (Auth::check()) {
            $today = DB::one("SELECT * FROM bookings WHERE user_id=? AND DATE(start_at)=? AND status IN ('confirmed','pending','completed') ORDER BY start_at DESC LIMIT 1", [Auth::id(), date('Y-m-d')]);
        }
        if ($staff) { $_SESSION['cart_rx_staff'] = (int)$staff['id']; $_SESSION['cart_rx_at'] = time(); }
        View::render('shop/chair', ['pageTitle' => $chair['label'], 'chair' => $chair, 'staff' => $staff, 'products' => $products, 'today' => $today, 'token' => $token, 'noindex' => true]);
    }

    /** Add a product to today's invoice: reserved for pickup and paid at the counter. */
    public function chairAdd(string $token): void
    {
        $chair = DB::one('SELECT * FROM chairs WHERE token=?', [strtolower($token)]);
        if (!$chair) abort(404);
        $u = Auth::requireCustomer();
        $pid = input_int('product_id');
        $b = DB::one("SELECT * FROM bookings WHERE user_id=? AND DATE(start_at)=? AND status IN ('confirmed','pending','completed') ORDER BY start_at DESC LIMIT 1", [$u['id'], date('Y-m-d')]);
        if (!$b) {
            cart()->add($pid, 1);
            flash('ok', 'به سبد خرید اضافه شد.');
            redirect(url('cart'));
        }
        DB::tx(fn() => Orders::createPickup((int)$u['id'], (int)$b['id'], [$pid => 1], $chair['staff_id'] ? (int)$chair['staff_id'] : null));
        flash('ok', 'به فاکتور امروز شما اضافه شد؛ هنگام تسویه در سالن تحویل می‌گیرید.');
        redirect(url('c/' . $token));
    }
}
