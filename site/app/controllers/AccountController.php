<?php
declare(strict_types=1);

final class AccountController
{
    private function view(string $view, array $data, string $current): void
    {
        View::render('account/' . $view, $data + ['accCurrent' => $current, 'noindex' => true, 'navCurrent' => 'account']);
    }

    public function index(): void
    {
        $u = Auth::requireCustomer();
        $upcoming = DB::all("SELECT b.*, s.name sname, s.photo sphoto FROM bookings b JOIN staff s ON s.id=b.staff_id WHERE b.user_id=? AND b.start_at > ? AND b.status IN ('pending','confirmed','awaiting_payment','held') ORDER BY b.start_at LIMIT 5", [$u['id'], date('Y-m-d H:i:s', time() - 3600)]);
        $last = DB::one("SELECT b.*, s.name sname FROM bookings b JOIN staff s ON s.id=b.staff_id WHERE b.user_id=? AND b.status='completed' AND b.guest_name IS NULL ORDER BY b.start_at DESC LIMIT 1", [$u['id']]);
        $style = DB::one('SELECT sn.*, s.name sname FROM style_notes sn LEFT JOIN staff s ON s.id=sn.staff_id WHERE sn.user_id=? ORDER BY sn.id DESC LIMIT 1', [$u['id']]);
        $membership = BookingService::activeMembership((int)$u['id']);
        $nextDue = ($u['avg_interval_days'] && $u['last_visit_at']) ? date('Y-m-d', strtotime($u['last_visit_at'] . ' +' . (int)$u['avg_interval_days'] . ' days')) : null;
        $this->view('index', ['pageTitle' => 'حساب من', 'u' => $u, 'upcoming' => $upcoming, 'last' => $last, 'style' => $style, 'membership' => $membership, 'nextDue' => $nextDue], 'index');
    }

    public function bookings(): void
    {
        $u = Auth::requireCustomer();
        $pg = paginate('SELECT COUNT(*) FROM bookings WHERE user_id=?', [$u['id']], 15);
        $rows = DB::all("SELECT b.*, s.name sname, (SELECT GROUP_CONCAT(name SEPARATOR '، ') FROM booking_items WHERE booking_id=b.id) services
            FROM bookings b JOIN staff s ON s.id=b.staff_id WHERE b.user_id=? ORDER BY b.start_at DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", [$u['id']]);
        $this->view('bookings', ['pageTitle' => 'نوبت‌های من', 'rows' => $rows, 'pg' => $pg], 'bookings');
    }

    private function own(string $code): array
    {
        $u = Auth::requireCustomer();
        $b = DB::one('SELECT * FROM bookings WHERE code=? AND user_id=?', [$code, $u['id']]);
        if (!$b) abort(404);
        return $b;
    }

    public function booking(string $code): void
    {
        $b = $this->own($code);
        $review = DB::one('SELECT * FROM reviews WHERE booking_id=?', [$b['id']]);
        $this->view('booking', [
            'pageTitle' => 'نوبت ' . $b['code'], 'b' => $b, 'staff' => DB::find('staff', (int)$b['staff_id']), 'items' => BookingService::items((int)$b['id']),
            'canCancel' => BookingService::canCustomerChange($b, 'cancel'), 'canMove' => BookingService::canCustomerChange($b, 'move') && $b['status'] !== 'awaiting_payment',
            'review' => $review, 'reviewLink' => url('review/' . $b['code'] . '/' . BookingService::token($b, 'review')),
            'group' => BookingService::groupOf($b),
        ], 'bookings');
    }

    public function cancel(string $code): void
    {
        $b = $this->own($code);
        if (!BookingService::canCustomerChange($b, 'cancel')) { flash('error', 'مهلت لغو آنلاین این نوبت گذشته است. لطفا با سالن تماس بگیرید.'); redirect(url('account/bookings/' . $code)); }
        $refunds = BookingService::refundsOnCancel($b);
        BookingService::cancelGroup($b, mb_substr((string)input('reason', 'لغو توسط مشتری'), 0, 200));
        flash('ok', 'نوبت لغو شد.' . ($refunds ? ' بیعانه به کیف پول شما برگشت.' : ''));
        redirect(url('account/bookings/' . $code));
    }

    public function move(string $code): void
    {
        $b = $this->own($code);
        if (!BookingService::canCustomerChange($b, 'move')) { flash('error', 'مهلت جابه‌جایی آنلاین گذشته است.'); redirect(url('account/bookings/' . $code)); }
        $ids = array_map('intval', DB::col('SELECT service_id FROM booking_items WHERE booking_id=?', [$b['id']]));
        $minOff = (int)$b['offpeak_discount'] > 0 ? max(1, Slots::offpeakPct(strtotime($b['start_at']))) : 0;
        $this->view('move', ['pageTitle' => 'جابه‌جایی نوبت', 'b' => $b, 'serviceIds' => $ids, 'minOff' => $minOff, 'staff' => DB::find('staff', (int)$b['staff_id'])], 'bookings');
    }

    public function moveSave(string $code): void
    {
        $b = $this->own($code);
        if (!BookingService::canCustomerChange($b, 'move') || $b['group_code'] || $b['status'] === 'awaiting_payment') { flash('error', 'این نوبت قابل جابه‌جایی آنلاین نیست.'); redirect(url('account/bookings/' . $code)); }
        $date = (string)input('date');
        $time = (string)input('time');
        $staff = input_int('staff') ?: (int)$b['staff_id'];
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}$/', $time) || !Slots::withinBookingWindow($date)) {
            flash('error', 'زمان انتخابی معتبر نیست.');
            redirect(url('account/bookings/' . $code . '/move'));
        }
        $ids = array_map('intval', DB::col('SELECT service_id FROM booking_items WHERE booking_id=?', [$b['id']]));
        if (!array_filter(Catalog::staffFor($ids), fn($s) => (int)$s['id'] === $staff)) $staff = (int)$b['staff_id'];
        $r = BookingService::reschedule($b, $staff, strtotime("$date $time:00"));
        if (!$r['ok']) { flash('error', $r['error']); redirect(url('account/bookings/' . $code . '/move')); }
        flash('ok', 'نوبت جابه‌جا شد.');
        redirect(url('account/bookings/' . $code));
    }

    public function orders(): void
    {
        $u = Auth::requireCustomer();
        $rows = DB::all('SELECT * FROM orders WHERE user_id=? ORDER BY id DESC LIMIT 50', [$u['id']]);
        $this->view('orders', ['pageTitle' => 'سفارش‌های من', 'rows' => $rows], 'orders');
    }

    public function order(string $code): void
    {
        $u = Auth::requireCustomer();
        $o = DB::one('SELECT * FROM orders WHERE code=? AND user_id=?', [$code, $u['id']]);
        if (!$o) abort(404);
        $this->view('order', ['pageTitle' => 'سفارش ' . $o['code'], 'o' => $o, 'items' => Orders::items((int)$o['id'])], 'orders');
    }

    public function wallet(): void
    {
        $u = Auth::requireCustomer();
        $tx = DB::all('SELECT * FROM wallet_tx WHERE user_id=? ORDER BY id DESC LIMIT 50', [$u['id']]);
        $this->view('wallet', ['pageTitle' => 'کیف پول', 'u' => $u, 'tx' => $tx], 'wallet');
    }

    public function topup(): void
    {
        $u = Auth::requireCustomer();
        $amount = input_int('amount');
        if ($amount < 50000 || $amount > 50000000) { flash('error', 'مبلغ بین ۵۰ هزار تا ۵۰ میلیون تومان باشد.'); redirect(url('account/wallet')); }
        $r = Payments::start('wallet', (int)$u['id'], $amount, $u, 'افزایش موجودی کیف پول');
        if (!$r['ok']) { flash('error', $r['error']); redirect(url('account/wallet')); }
        redirect($r['url']);
    }

    public function redeemGift(): void
    {
        $u = Auth::requireCustomer();
        if (!RateLimiter::hit('gift|' . $u['id'], 8, 3600)) { flash('error', 'تلاش زیاد؛ کمی بعد امتحان کنید.'); redirect(url('account/wallet')); }
        $r = Extras::redeemGiftCard((string)input('code'), (int)$u['id']);
        flash($r['ok'] ? 'ok' : 'error', $r['ok'] ? money($r['amount']) . ' به کیف پول شما اضافه شد.' : $r['error']);
        redirect(url('account/wallet'));
    }

    public function club(): void
    {
        $u = Auth::requireCustomer();
        $m = BookingService::activeMembership((int)$u['id']);
        $plan = $m ? DB::find('membership_plans', (int)$m['plan_id']) : null;
        $remaining = [];
        if ($m) {
            foreach (json_decode((string)$m['remaining'], true) ?: [] as $sid => $cnt) {
                $s = DB::find('services', (int)$sid);
                if ($s) $remaining[] = ['name' => $s['name'], 'count' => (int)$cnt];
            }
        }
        $this->view('club', ['pageTitle' => 'اشتراک و امتیازها', 'u' => $u, 'm' => $m, 'plan' => $plan, 'remaining' => $remaining, 'plans' => DB::all('SELECT * FROM membership_plans WHERE active=1 ORDER BY sort')], 'club');
    }

    public function buyMembership(string $id): void
    {
        $u = Auth::requireCustomer();
        $plan = DB::one('SELECT * FROM membership_plans WHERE id=? AND active=1', [(int)$id]);
        if (!$plan) abort(404);
        $mid = DB::insert('memberships', ['user_id' => $u['id'], 'plan_id' => $plan['id'], 'status' => 'awaiting_payment', 'price' => $plan['price'], 'created_at' => now()]);
        $r = Payments::start('membership', $mid, (int)$plan['price'], $u, 'اشتراک ' . $plan['name']);
        if (!$r['ok']) { flash('error', $r['error']); redirect(url('club')); }
        redirect($r['url']);
    }

    public function style(): void
    {
        $u = Auth::requireCustomer();
        $notes = DB::all('SELECT sn.*, s.name sname, b.code bcode FROM style_notes sn LEFT JOIN staff s ON s.id=sn.staff_id LEFT JOIN bookings b ON b.id=sn.booking_id WHERE sn.user_id=? ORDER BY sn.id DESC', [$u['id']]);
        $this->view('style', ['pageTitle' => 'حافظه استایل', 'notes' => $notes], 'style');
    }

    public function profile(): void
    {
        $u = Auth::requireCustomer();
        $this->view('profile', ['pageTitle' => 'مشخصات', 'u' => $u], 'profile');
    }

    public function profileSave(): void
    {
        $u = Auth::requireCustomer();
        $v = Validator::make($_POST, ['name' => 'required|min:2|max:100', 'email' => 'email|max:150', 'birth' => 'jdate'], ['name' => 'نام', 'email' => 'ایمیل', 'birth' => 'تاریخ تولد']);
        if ($v->fails()) { flash('error', $v->first()); redirect(url('account/profile')); }
        $hair = array_intersect((array)($_POST['hair'] ?? []), ['straight', 'wavy', 'curly', 'thin', 'round', 'oval', 'square', 'long']);
        DB::update('users', [
            'name' => $v->data['name'], 'email' => $v->data['email'], 'birth_date' => $v->data['birth'],
            'sms_opt_in' => !empty($_POST['sms_opt_in']) ? 1 : 0,
            'pref_drink' => in_array(input('drink'), ['espresso', 'tea', 'water', 'none'], true) ? input('drink') : null,
            'pref_mode' => in_array(input('mode'), ['chat', 'quiet'], true) ? input('mode') : null,
            'hair_profile' => implode(',', $hair) ?: null,
            'updated_at' => now(),
        ], 'id=?', [$u['id']]);
        flash('ok', 'مشخصات ذخیره شد.');
        redirect(url('account/profile'));
    }
}
