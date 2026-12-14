<?php
declare(strict_types=1);

final class BookingController
{
    private function ids(string $key = 'services'): array
    {
        $raw = (string)input($key, '');
        return array_values(array_unique(array_filter(array_map('intval', explode(',', en_digits($raw))))));
    }

    /** The booking wizard. Prefills: ?service=, ?staff=, ?style= (lookbook id), ?repeat=1, ?date=&time= */
    public function wizard(): void
    {
        if (!Settings::bool('booking_enabled')) {
            View::render('pages/error', ['pageTitle' => 'نوبت‌دهی', 'code' => '', 'title' => 'نوبت‌دهی آنلاین موقتا بسته است', 'msg' => 'لطفا تلفنی هماهنگ کنید.']);
            return;
        }
        $pre = ['services' => [], 'staff' => input_int('staff'), 'style' => null, 'date' => (string)input('date', ''), 'time' => (string)input('time', ''), 'note' => ''];
        if ($sid = input_int('service')) $pre['services'][] = $sid;
        foreach ($this->ids('services') as $i) $pre['services'][] = $i;
        if ($gid = input_int('style')) {
            $g = DB::one('SELECT * FROM gallery WHERE id=? AND active=1', [$gid]);
            if ($g) {
                $pre['style'] = $g;
                if ($g['service_id']) $pre['services'][] = (int)$g['service_id'];
                if (!$pre['staff'] && $g['staff_id']) $pre['staff'] = (int)$g['staff_id'];
            }
        }
        $last = null;
        if (input('repeat') && Auth::check()) {
            $last = DB::one("SELECT * FROM bookings WHERE user_id=? AND status='completed' AND guest_name IS NULL ORDER BY start_at DESC LIMIT 1", [Auth::id()]);
            if ($last) {
                $pre['services'] = array_map('intval', DB::col('SELECT service_id FROM booking_items WHERE booking_id=? AND service_id IS NOT NULL', [$last['id']]));
                $pre['staff'] = (int)$last['staff_id'];
                $note = DB::val('SELECT notes FROM style_notes WHERE user_id=? ORDER BY id DESC LIMIT 1', [Auth::id()]);
                $pre['note'] = 'مثل دفعه قبل' . ($note ? ' — ' . $note : '');
            }
        }
        $pre['services'] = array_values(array_unique($pre['services']));
        $user = Auth::user();
        View::render('booking/wizard', [
            'pageTitle' => 'رزرو نوبت',
            'cats' => Catalog::categoriesWithServices(),
            'pre' => $pre,
            'last' => $last,
            'user' => $user,
            'depositOn' => Settings::bool('deposit_enabled'),
            'trusted' => $user && (int)$user['trusted'] === 1 && Settings::bool('trusted_skip_deposit'),
            'navCurrent' => 'book',
            'hideBar' => true,
        ]);
    }

    public function apiStaff(): void
    {
        $ids = $this->ids();
        $out = [];
        foreach (Catalog::staffFor($ids) as $s) {
            $q = Catalog::quote((int)$s['id'], $ids);
            $r = Catalog::staffRating((int)$s['id']);
            $out[] = [
                'id' => (int)$s['id'], 'name' => $s['name'], 'title' => $s['title'], 'photo' => upload_url($s['photo'], asset('img/chair.jpg')),
                'price' => $q['price'], 'price_label' => money($q['price']), 'duration' => $q['duration'], 'duration_label' => minutes_label($q['duration']),
                'rating' => $r['avg'], 'rating_label' => $r['count'] ? fa_digits(number_format($r['avg'], 1)) . ' از ' . fa_digits($r['count']) . ' نظر' : '',
            ];
        }
        json_out(['ok' => true, 'staff' => $out]);
    }

    public function apiDates(): void
    {
        $ids = $this->ids();
        if (!$ids) json_out(['ok' => false, 'error' => 'خدمتی انتخاب نشده'], 422);
        if (!RateLimiter::hit('dates|' . client_ip(), 120, 60)) json_out(['ok' => false, 'error' => 'لطفا کمی صبر کنید.'], 429);
        $staff = input_int('staff') ?: null;
        $out = [];
        foreach (Slots::availableDates($ids, $staff) as $d => $free) {
            $out[] = [
                'date' => $d, 'free' => $free, 'holiday' => Slots::isHoliday($d),
                'dow' => Jalali::format($d, 'l'), 'day' => Jalali::format($d, 'j'), 'month' => Jalali::format($d, 'F'),
                'label' => Jalali::dayLabel($d),
            ];
        }
        json_out(['ok' => true, 'dates' => $out]);
    }

    public function apiSlots(): void
    {
        $ids = $this->ids();
        $date = (string)input('date', '');
        if (!$ids || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !Slots::withinBookingWindow($date)) json_out(['ok' => false, 'error' => 'تاریخ نامعتبر'], 422);
        if (!RateLimiter::hit('slots|' . client_ip(), 240, 60)) json_out(['ok' => false, 'error' => 'لطفا کمی صبر کنید.'], 429);
        $staff = input_int('staff') ?: null;
        $slots = [];
        foreach (Slots::forDay($ids, $date, $staff) as $hm => $staffIds) {
            $ts = strtotime("$date $hm:00");
            $slots[] = ['time' => $hm, 'label' => fa_digits($hm), 'staff' => $staffIds, 'off' => Slots::offpeakPct($ts), 'period' => (int)substr($hm, 0, 2) < 14 ? 'صبح و ظهر' : ((int)substr($hm, 0, 2) < 18 ? 'عصر' : 'شب')];
        }
        json_out(['ok' => true, 'slots' => $slots, 'label' => Jalali::format($date, 'l j F')]);
    }

    /** Most booked online service; cached for 6 hours (the query scans every booking item). */
    private function topService(): int
    {
        $f = STORAGE_PATH . '/cache/top-service.json';
        if (is_file($f) && filemtime($f) > time() - 6 * 3600 && ($id = (int)@file_get_contents($f)) && DB::val('SELECT id FROM services WHERE id=? AND active=1 AND online=1', [$id])) return $id;
        $id = (int)DB::val("SELECT s.id FROM services s LEFT JOIN booking_items bi ON bi.service_id=s.id WHERE s.active=1 AND s.online=1 GROUP BY s.id, s.sort ORDER BY COUNT(bi.id) DESC, s.sort LIMIT 1");
        @file_put_contents($f, (string)$id);
        return $id;
    }

    /** "Who's free today?" — nearest free times today across barbers for the most booked haircut. */
    public function apiFreeToday(): void
    {
        $sid = input_int('service') ?: $this->topService();
        if (!$sid) json_out(['ok' => true, 'slots' => []]);
        $today = date('Y-m-d');
        $slots = Slots::forDay([$sid], $today);
        $day = $today;
        if (!$slots) { $day = date('Y-m-d', strtotime('+1 day')); $slots = Slots::forDay([$sid], $day); }
        $staffNames = [];
        foreach (DB::all('SELECT id, name FROM staff') as $s) $staffNames[(int)$s['id']] = $s['name'];
        $out = [];
        foreach (array_slice($slots, 0, 6, true) as $hm => $ids) {
            $out[] = ['time' => $hm, 'label' => fa_digits($hm), 'staff' => $ids[0], 'staff_name' => $staffNames[$ids[0]] ?? '', 'more' => count($ids) - 1];
        }
        json_out(['ok' => true, 'day' => $day, 'day_label' => Jalali::dayLabel($day), 'service' => $sid, 'slots' => $out]);
    }

    public function apiRelated(): void
    {
        $out = [];
        foreach (Catalog::relatedProducts($this->ids(), 2) as $p) {
            $out[] = ['id' => (int)$p['id'], 'name' => $p['name'], 'price' => Orders::unitPrice($p), 'price_label' => money(Orders::unitPrice($p)), 'image' => upload_url($p['image'])];
        }
        json_out(['ok' => true, 'products' => $out]);
    }

    /** Price preview: off-peak, coupon, deposit. */
    public function apiQuote(): void
    {
        $ids = $this->ids();
        $staff = input_int('staff');
        $date = (string)input('date', '');
        $time = (string)input('time', '');
        $people = max(1, min(Settings::int('max_group_size', 4), input_int('people', 1)));
        if (!$ids || !$staff) json_out(['ok' => false, 'error' => 'اطلاعات ناقص است'], 422);
        $q = Catalog::quote($staff, $ids);
        $subtotal = $q['price'];
        $user = Auth::user();
        // Membership coverage (main person)
        $covered = 0;
        $m = null;
        if ($user && ($m = BookingService::activeMembership((int)$user['id']))) {
            $rem = json_decode((string)$m['remaining'], true) ?: [];
            foreach ($q['items'] as $it) if (!empty($rem[(string)$it['service_id']])) $covered += $it['price'];
        }
        $groupSubtotal = $subtotal * $people - $covered;
        $offPct = ($date && $time && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && preg_match('/^\d{2}:\d{2}$/', $time)) ? Slots::offpeakPct(strtotime("$date $time:00")) : 0;
        $off = (int)floor($groupSubtotal * $offPct / 100);
        $discount = 0;
        $couponMsg = null;
        $code = trim((string)input('coupon', ''));
        if ($code !== '') {
            if (!RateLimiter::hit('coupon|' . client_ip(), 20, 600)) json_out(['ok' => false, 'error' => 'تعداد تلاش برای کد تخفیف زیاد است.'], 429);
            $c = Coupons::check($code, $user ? (int)$user['id'] : null, 'booking', $groupSubtotal - $off);
            if ($c['ok']) { $discount = (int)$c['discount']; $couponMsg = 'کد تخفیف اعمال شد.'; }
            else $couponMsg = $c['error'];
        }
        $total = max(0, $groupSubtotal - $off - $discount);
        // Deposit: the same per-person split as BookingService::create (membership covers person 1 only).
        $deposit = 0;
        if (BookingService::depositRequired($user ?: ['trusted' => 0, 'no_show_count' => 0])) {
            $rem = isset($m) && $m ? (json_decode((string)$m['remaining'], true) ?: []) : [];
            for ($i = 0; $i < $people; $i++) {
                $items = $q['items'];
                if ($i === 0) foreach ($items as &$it) { if (!empty($rem[(string)$it['service_id']])) $it['price'] = 0; } unset($it);
                $sub = array_sum(array_column($items, 'price'));
                $share = intdiv($discount, $people) + ($i === 0 ? $discount % $people : 0);
                $deposit += BookingService::depositAmount(max(0, $sub - (int)floor($sub * $offPct / 100) - $share), $items);
            }
        }
        json_out([
            'ok' => true, 'subtotal' => $groupSubtotal, 'subtotal_label' => money($groupSubtotal), 'covered' => $covered, 'covered_label' => money($covered),
            'off_pct' => $offPct, 'off' => $off, 'off_label' => money($off), 'discount' => $discount, 'discount_label' => money($discount),
            'coupon_msg' => $couponMsg, 'coupon_ok' => $discount > 0, 'total' => $total, 'total_label' => money($total),
            'deposit' => $deposit, 'deposit_label' => money($deposit), 'duration_label' => minutes_label($q['duration']),
            'wallet' => $user ? (int)$user['wallet_balance'] : 0, 'wallet_label' => $user ? money($user['wallet_balance']) : '',
        ]);
    }

    public function submit(): void
    {
        $user = Auth::user();
        if (!$user) json_out(['ok' => false, 'error' => 'ابتدا با شماره موبایل وارد شوید.', 'login' => true], 401);
        if (!RateLimiter::hit('book|' . $user['id'], 12, 3600)) json_out(['ok' => false, 'error' => 'تعداد درخواست‌های رزرو زیاد است. کمی بعد دوباره امتحان کنید.'], 429);
        // A customer can hold at most 3 upcoming unpaid/confirmed bookings (anti-abuse).
        $open = (int)DB::val("SELECT COUNT(*) FROM bookings WHERE user_id=? AND start_at > ? AND status IN ('pending','confirmed','awaiting_payment') AND guest_name IS NULL", [$user['id'], now()]);
        if ($open >= 3) json_out(['ok' => false, 'error' => 'شما سه نوبت فعال دارید. برای نوبت بیشتر با سالن تماس بگیرید.'], 422);
        if (!empty($_POST['name']) && !$user['name']) {
            DB::update('users', ['name' => mb_substr(trim((string)$_POST['name']), 0, 100)], 'id=?', [$user['id']]);
            $user = DB::find('users', (int)$user['id']);
        }
        $guests = array_slice(array_filter(array_map(fn($g) => mb_substr(trim((string)$g), 0, 60), (array)($_POST['guests'] ?? []))), 0, 3);
        $styleRef = null;
        if ($gid = input_int('style')) $styleRef = 'lookbook:' . $gid;
        $res = BookingService::create([
            'user' => $user,
            'staff_id' => input_int('staff'),
            'service_ids' => $this->ids(),
            'date' => (string)input('date'),
            'time' => (string)input('time'),
            'guests' => $guests,
            'pref_drink' => input('drink'),
            'pref_mode' => input('mode'),
            'note' => (string)input('note', ''),
            'coupon' => (string)input('coupon', ''),
            'style_ref' => $styleRef,
            'products' => array_slice((array)($_POST['products'] ?? []), 0, 4),
            'use_wallet' => !empty($_POST['use_wallet']),
            'source' => 'online',
        ]);
        if (!$res['ok']) json_out(['ok' => false, 'error' => $res['error']], 422);
        $b = $res['bookings'][0];
        log_activity('booking.create', $b['code']);
        if ($res['pay'] > 0) {
            $pay = Payments::start('booking', (int)$b['id'], (int)$res['pay'], $user, 'بیعانه نوبت ' . $b['code']);
            if (!$pay['ok']) {
                json_out(['ok' => true, 'redirect' => url('booking/done/' . $b['code']), 'warning' => $pay['error']]);
            }
            json_out(['ok' => true, 'redirect' => $pay['url']]);
        }
        if ($b['status'] !== 'awaiting_payment') BookingService::notifyCreated($b);
        json_out(['ok' => true, 'redirect' => url('booking/done/' . $b['code'])]);
    }

    private function ownBooking(string $code): array
    {
        $u = Auth::requireCustomer();
        $b = DB::one('SELECT * FROM bookings WHERE code=? AND user_id=?', [$code, $u['id']]);
        if (!$b) abort(404);
        return $b;
    }

    public function done(string $code): void
    {
        $b = $this->ownBooking($code);
        $group = BookingService::groupOf($b);
        $staff = DB::find('staff', (int)$b['staff_id']);
        $pickup = DB::one("SELECT * FROM orders WHERE booking_id=? AND fulfillment='pickup' AND status IN ('processing','ready_pickup')", [$b['id']]);
        View::render('booking/done', [
            'pageTitle' => 'نوبت ثبت شد', 'b' => $b, 'group' => $group, 'staff' => $staff,
            'items' => BookingService::items((int)$b['id']), 'pickup' => $pickup, 'pickupItems' => $pickup ? Orders::items((int)$pickup['id']) : [],
            'noindex' => true,
        ]);
    }

    public function ics(string $code): void
    {
        $b = $this->ownBooking($code);
        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: attachment; filename="booking-' . $b['code'] . '.ics"');
        echo BookingService::ics($b);
    }

    /** Link from SMS: view and cancel without a password. */
    public function manage(string $code, string $token): void
    {
        $b = DB::one('SELECT * FROM bookings WHERE code=?', [$code]);
        if (!$b || !BookingService::verifyToken($b, 'manage', $token)) abort(404);
        View::render('booking/manage', [
            'pageTitle' => 'نوبت شما', 'b' => $b, 'staff' => DB::find('staff', (int)$b['staff_id']), 'items' => BookingService::items((int)$b['id']),
            'token' => $token, 'canCancel' => BookingService::canCustomerChange($b, 'cancel'), 'noindex' => true,
        ]);
    }

    public function manageCancel(string $code, string $token): void
    {
        $b = DB::one('SELECT * FROM bookings WHERE code=?', [$code]);
        if (!$b || !BookingService::verifyToken($b, 'manage', $token)) abort(404);
        if (!BookingService::canCustomerChange($b, 'cancel')) { flash('error', 'مهلت لغو این نوبت گذشته است. لطفا با سالن تماس بگیرید.'); redirect(url("b/$code/$token")); }
        $refunds = BookingService::refundsOnCancel($b);
        BookingService::cancelGroup($b, 'لغو توسط مشتری (لینک پیامک)');
        flash('ok', 'نوبت لغو شد.' . ($refunds ? ' بیعانه به کیف پول شما برگشت.' : ''));
        redirect(url("b/$code/$token"));
    }

    public function waitlistJoin(): void
    {
        $u = Auth::user();
        if (!$u) json_out(['ok' => false, 'error' => 'ابتدا وارد شوید.', 'login' => true], 401);
        $date = (string)input('date', '');
        $ids = $this->ids();
        if (!$ids || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !Slots::withinBookingWindow($date)) json_out(['ok' => false, 'error' => 'اطلاعات نامعتبر'], 422);
        if (!RateLimiter::hit('wait|' . $u['id'], 10, 3600)) json_out(['ok' => false, 'error' => 'درخواست زیاد است.'], 429);
        Waitlist::join((int)$u['id'], $date, input_int('staff') ?: null, $ids);
        json_out(['ok' => true, 'message' => 'در لیست انتظار ' . Jalali::dayLabel($date) . ' هستید. اگر وقتی خالی شود پیامک می‌گیرید و ۱۰ دقیقه برای شما نگه داشته می‌شود.']);
    }

    private function offer(string $token): array
    {
        if (!preg_match('/^[a-f0-9]{24}$/', $token)) abort(404);
        $w = DB::one('SELECT * FROM waitlist WHERE token=?', [$token]);
        if (!$w) abort(404);
        $b = DB::one("SELECT * FROM bookings WHERE user_id=? AND staff_id=? AND start_at=? ORDER BY id DESC LIMIT 1", [$w['user_id'], $w['offer_staff_id'], $w['offer_start']]);
        return [$w, $b];
    }

    public function waitlistOffer(string $token): void
    {
        [$w, $b] = $this->offer($token);
        $valid = $w['status'] === 'offered' && $b && $b['status'] === 'held' && $b['hold_expires_at'] > now();
        View::render('booking/waitlist', [
            'pageTitle' => 'وقت خالی برای شما', 'w' => $w, 'b' => $b, 'valid' => $valid, 'token' => $token,
            'staff' => $b ? DB::find('staff', (int)$b['staff_id']) : null, 'items' => $b ? BookingService::items((int)$b['id']) : [],
            'deposit' => $b ? (int)$b['deposit_amount'] : 0, 'noindex' => true,
        ]);
    }

    public function waitlistClaim(string $token): void
    {
        [$w, $b] = $this->offer($token);
        $u = Auth::requireCustomer();
        if ((int)$w['user_id'] !== (int)$u['id']) abort(403, 'این پیشنهاد برای حساب دیگری است.');
        if (!($w['status'] === 'offered' && $b && $b['status'] === 'held' && $b['hold_expires_at'] > now())) {
            flash('error', 'مهلت این پیشنهاد تمام شده است.');
            redirect(url('book'));
        }
        DB::update('waitlist', ['status' => 'booked'], 'id=?', [$w['id']]);
        if (BookingService::depositRequired($u) && (int)$b['deposit_amount'] > 0) {
            DB::update('bookings', ['status' => 'awaiting_payment', 'hold_expires_at' => date('Y-m-d H:i:s', time() + Settings::int('hold_minutes', 12) * 60)], 'id=?', [$b['id']]);
            $r = Payments::start('booking', (int)$b['id'], (int)$b['deposit_amount'], $u, 'بیعانه نوبت ' . $b['code']);
            if ($r['ok']) redirect($r['url']);
            flash('error', $r['error']);
            redirect(url('booking/done/' . $b['code']));
        }
        DB::update('bookings', ['status' => 'confirmed', 'hold_expires_at' => null, 'updated_at' => now()], 'id=?', [$b['id']]);
        BookingService::notifyCreated(DB::find('bookings', (int)$b['id']));
        redirect(url('booking/done/' . $b['code']));
    }

    public function review(string $code, string $token): void
    {
        $b = DB::one("SELECT * FROM bookings WHERE code=? AND status='completed'", [$code]);
        if (!$b || !BookingService::verifyToken($b, 'review', $token)) abort(404);
        $existing = DB::one('SELECT * FROM reviews WHERE booking_id=?', [$b['id']]);
        View::render('booking/review', ['pageTitle' => 'نظر شما', 'b' => $b, 'staff' => DB::find('staff', (int)$b['staff_id']), 'existing' => $existing, 'token' => $token, 'noindex' => true]);
    }

    public function reviewSave(string $code, string $token): void
    {
        $b = DB::one("SELECT * FROM bookings WHERE code=? AND status='completed'", [$code]);
        if (!$b || !BookingService::verifyToken($b, 'review', $token)) abort(404);
        $rating = max(1, min(5, input_int('rating', 5)));
        $comment = mb_substr(trim((string)input('comment', '')), 0, 1000);
        if (DB::val('SELECT id FROM reviews WHERE booking_id=?', [$b['id']])) { flash('ok', 'نظر شما قبلا ثبت شده است.'); redirect(url("review/$code/$token")); }
        DB::insert('reviews', ['booking_id' => $b['id'], 'user_id' => $b['user_id'], 'staff_id' => $b['staff_id'], 'rating' => $rating, 'comment' => $comment ?: null, 'status' => 'pending', 'created_at' => now()]);
        flash('ok', 'ممنون! نظر شما ثبت شد.');
        redirect(url("review/$code/$token"));
    }
}
