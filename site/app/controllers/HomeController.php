<?php
declare(strict_types=1);

final class HomeController
{
    public function index(): void
    {
        $cats = Catalog::categoriesWithServices();
        $staff = Catalog::activeStaff();
        foreach ($staff as &$s) $s['rating'] = Catalog::staffRating((int)$s['id']);
        unset($s);
        $products = DB::all('SELECT * FROM products WHERE active=1 ORDER BY featured DESC, sold_count DESC, id DESC LIMIT 4');
        $minPrice = (int)DB::val('SELECT MIN(price) FROM services WHERE active=1 AND online=1 AND price>0');
        $reviews = DB::all("SELECT r.*, u.name uname, s.name sname FROM reviews r JOIN users u ON u.id=r.user_id LEFT JOIN staff s ON s.id=r.staff_id WHERE r.status='approved' AND r.rating>=4 AND r.comment IS NOT NULL AND r.comment<>'' ORDER BY r.id DESC LIMIT 3");
        View::render('pages/home', [
            'pageTitle' => Settings::get('site_name') . ' | ' . Settings::get('site_tagline'),
            'cats' => $cats, 'staff' => $staff, 'products' => $products, 'minPrice' => $minPrice, 'reviews' => $reviews,
            'navCurrent' => 'home', 'isHome' => true,
        ]);
    }

    public function services(): void
    {
        View::render('pages/services', ['pageTitle' => 'خدمات و قیمت‌ها', 'cats' => Catalog::categoriesWithServices(), 'navCurrent' => 'services']);
    }

    public function barbers(): void
    {
        $staff = Catalog::activeStaff(false);
        foreach ($staff as &$s) $s['rating'] = Catalog::staffRating((int)$s['id']);
        unset($s);
        View::render('pages/barbers', ['pageTitle' => 'آرایشگران', 'staff' => $staff, 'navCurrent' => 'barbers']);
    }

    public function barber(string $slug): void
    {
        $s = DB::one('SELECT * FROM staff WHERE slug=? AND active=1', [$slug]);
        if (!$s) abort(404);
        $s['rating'] = Catalog::staffRating((int)$s['id']);
        $services = DB::all('SELECT s.*, COALESCE(ss.price_override, s.price) eff_price FROM services s JOIN staff_services ss ON ss.service_id=s.id WHERE ss.staff_id=? AND s.active=1 ORDER BY s.sort', [$s['id']]);
        $works = DB::all('SELECT * FROM gallery WHERE staff_id=? AND active=1 ORDER BY sort, id DESC LIMIT 12', [$s['id']]);
        $reviews = DB::all("SELECT r.*, u.name uname FROM reviews r JOIN users u ON u.id=r.user_id WHERE r.staff_id=? AND r.status='approved' ORDER BY r.id DESC LIMIT 10", [$s['id']]);
        $next = $services ? Slots::next([(int)$services[0]['id']], (int)$s['id'], 4, 7) : [];
        View::render('pages/barber', ['pageTitle' => $s['name'], 'barber' => $s, 'services' => $services, 'works' => $works, 'reviews' => $reviews, 'next' => $next, 'navCurrent' => 'barbers']);
    }

    public function lookbook(): void
    {
        $face = (string)input('face', '');
        $hair = (string)input('hair', '');
        $where = ['g.active=1', 'g.is_lookbook=1'];
        $p = [];
        if (in_array($face, ['round', 'oval', 'square', 'long'], true)) { $where[] = 'FIND_IN_SET(?, g.face_shapes)'; $p[] = $face; }
        if (in_array($hair, ['straight', 'wavy', 'curly', 'thin'], true)) { $where[] = 'FIND_IN_SET(?, g.hair_types)'; $p[] = $hair; }
        $items = DB::all('SELECT g.*, s.name sname, sv.name svname FROM gallery g LEFT JOIN staff s ON s.id=g.staff_id LEFT JOIN services sv ON sv.id=g.service_id WHERE ' . implode(' AND ', $where) . ' ORDER BY g.sort, g.id DESC', $p);
        View::render('pages/lookbook', ['pageTitle' => 'مدل‌ها', 'items' => $items, 'face' => $face, 'hair' => $hair, 'navCurrent' => 'lookbook']);
    }

    public function club(): void
    {
        $plans = DB::all('SELECT * FROM membership_plans WHERE active=1 ORDER BY sort, price');
        View::render('pages/club', ['pageTitle' => 'اشتراک و کارت هدیه', 'plans' => $plans, 'navCurrent' => 'club']);
    }

    public function gift(): void
    {
        View::render('pages/gift', ['pageTitle' => 'کارت هدیه', 'navCurrent' => 'club']);
    }

    public function giftBuy(): void
    {
        $u = Auth::requireCustomer();
        $v = Validator::make($_POST, [
            'amount' => 'required|int|min:200000|max:20000000',
            'recipient_name' => 'required|max:80',
            'recipient_mobile' => 'required|mobile',
            'sender_name' => 'max:80',
            'message' => 'max:280',
        ], ['amount' => 'مبلغ', 'recipient_name' => 'نام گیرنده', 'recipient_mobile' => 'موبایل گیرنده', 'sender_name' => 'نام شما', 'message' => 'پیام']);
        if ($v->fails()) { keep_old($_POST); flash('error', $v->first()); redirect(url('gift')); }
        $d = $v->data;
        $id = DB::insert('gift_cards', [
            'code' => Extras::newGiftCode(), 'amount' => $d['amount'], 'balance' => $d['amount'], 'buyer_id' => $u['id'],
            'sender_name' => $d['sender_name'] ?: $u['name'], 'recipient_name' => $d['recipient_name'], 'recipient_mobile' => $d['recipient_mobile'],
            'message' => $d['message'], 'status' => 'awaiting_payment', 'created_at' => now(),
        ]);
        clear_old();
        $r = Payments::start('giftcard', $id, (int)$d['amount'], $u, 'خرید کارت هدیه');
        if (!$r['ok']) { flash('error', $r['error']); redirect(url('gift')); }
        redirect($r['url']);
    }

    public function giftDone(string $code): void
    {
        $g = DB::one('SELECT * FROM gift_cards WHERE code=?', [$code]);
        if (!$g || (int)$g['buyer_id'] !== (int)Auth::id()) abort(404);
        View::render('pages/gift-done', ['pageTitle' => 'کارت هدیه', 'g' => $g]);
    }

    public function giftView(string $code): void
    {
        $g = DB::one("SELECT * FROM gift_cards WHERE code=? AND status IN ('active','used')", [strtoupper($code)]);
        if (!$g) abort(404);
        View::render('pages/gift-view', ['pageTitle' => 'کارت هدیه', 'g' => $g, 'noindex' => true]);
    }

    public function faq(): void
    {
        View::render('pages/faq', ['pageTitle' => 'سوال‌های پرتکرار', 'faqs' => DB::all('SELECT * FROM faqs WHERE active=1 ORDER BY sort, id')]);
    }

    public function contact(): void
    {
        View::render('pages/contact', ['pageTitle' => 'آدرس و تماس', 'navCurrent' => 'contact']);
    }

    public function page(string $slug): void
    {
        $p = DB::one('SELECT * FROM pages WHERE slug=?', [$slug]);
        if (!$p) abort(404);
        View::render('pages/page', ['pageTitle' => $p['title'], 'page' => $p]);
    }

    public function offline(): void
    {
        View::render('pages/error', ['pageTitle' => 'آفلاین', 'code' => '', 'title' => 'اتصال اینترنت برقرار نیست', 'msg' => 'وقتی دوباره آنلاین شدید صفحه را تازه کنید.']);
    }

    public function manifest(): void
    {
        header('Content-Type: application/manifest+json; charset=utf-8');
        header('Cache-Control: public, max-age=86400');
        $name = (string)Settings::get('site_name');
        echo json_encode([
            'name' => $name, 'short_name' => mb_substr($name, 0, 12), 'lang' => 'fa', 'dir' => 'rtl',
            'start_url' => url('/') . '?src=pwa', 'scope' => url('/'), 'display' => 'standalone',
            'background_color' => '#f7f3ec', 'theme_color' => '#f7f3ec',
            'icons' => [
                ['src' => url('assets/img/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => url('assets/img/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
            ],
            'shortcuts' => [['name' => 'رزرو نوبت', 'url' => url('book')], ['name' => 'نوبت‌های من', 'url' => url('account/bookings')]],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function sitemap(): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        $urls = ['', 'services', 'barbers', 'lookbook', 'shop', 'club', 'gift', 'faq', 'contact', 'book'];
        foreach (DB::col('SELECT slug FROM staff WHERE active=1') as $s) $urls[] = 'barbers/' . $s;
        foreach (DB::col('SELECT slug FROM products WHERE active=1') as $s) $urls[] = 'product/' . $s;
        foreach (DB::col('SELECT slug FROM pages') as $s) $urls[] = 'page/' . $s;
        echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as $u) echo '<url><loc>' . e(abs_url($u)) . '</loc></url>';
        echo '</urlset>';
    }
}
