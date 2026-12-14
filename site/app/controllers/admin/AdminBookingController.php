<?php
declare(strict_types=1);

final class AdminBookingController extends AdminBase
{
    /** Booking visible to the current user (barbers only see their own). */
    private function find(int $id): array
    {
        $b = DB::find('bookings', $id);
        if (!$b) abort(404);
        $mine = $this->myStaffId();
        if ($mine !== null && (int)$b['staff_id'] !== $mine) abort(403);
        return $b;
    }

    public function calendar(): void
    {
        $this->guard('calendar');
        $date = any_date((string)input('date', '')) ?? date('Y-m-d');
        $mine = $this->myStaffId();
        $staff = $mine !== null ? DB::all('SELECT * FROM staff WHERE id=?', [$mine]) : DB::all('SELECT * FROM staff WHERE active=1 ORDER BY sort, id');
        $ids = array_map(fn($s) => (int)$s['id'], $staff);
        $bookings = $ids ? DB::all("SELECT b.*, u.name uname, u.mobile umobile, (SELECT GROUP_CONCAT(name SEPARATOR '، ') FROM booking_items WHERE booking_id=b.id) services
            FROM bookings b LEFT JOIN users u ON u.id=b.user_id WHERE b.staff_id IN (" . DB::in($ids) . ") AND b.start_at BETWEEN ? AND ? AND b.status NOT IN ('cancelled','expired') ORDER BY b.start_at",
            array_merge($ids, [$date . ' 00:00:00', $date . ' 23:59:59'])) : [];
        // Visible hours: union of everybody's working hours that day, default 10-21.
        $w = iran_weekday($date);
        $range = DB::one("SELECT MIN(start_time) s, MAX(end_time) e FROM staff_hours WHERE weekday=? AND kind='work'", [$w]);
        $from = $range && $range['s'] ? (int)substr($range['s'], 0, 2) : 10;
        $to = $range && $range['e'] ? (int)ceil(((int)substr($range['e'], 0, 2) * 60 + (int)substr($range['e'], 3, 2)) / 60) : 21;
        $from = min($from, ...array_map(fn($b) => (int)date('G', strtotime($b['start_at'])), $bookings ?: [['start_at' => "$date 23:00"]]));
        $off = [];
        foreach ($staff as $s) $off[(int)$s['id']] = $this->offBlocks((int)$s['id'], $date, $from, $to);
        $this->view('calendar', [
            'pageTitle' => 'تقویم نوبت‌ها', 'date' => $date, 'staff' => $staff, 'bookings' => $bookings, 'from' => $from, 'to' => max($to, $from + 1), 'off' => $off,
            'holiday' => Slots::isHoliday($date),
            'topActions' => Auth::can('bookings') ? '<a class="btn btn--sm" href="' . url('admin/bookings/new', ['date' => $date]) . '">' . icon('plus') . ' نوبت جدید</a>' : '',
        ], 'calendar');
    }

    /** Non-working blocks (minutes from midnight) for shading the calendar. */
    private function offBlocks(int $staffId, string $date, int $from, int $to): array
    {
        $work = Slots::workIntervals($staffId, $date);
        $blocks = [];
        $cursor = strtotime("$date $from:00");
        $end = strtotime("$date $to:00");
        foreach ($work as [$s, $e]) {
            if ($s > $cursor) $blocks[] = [$cursor, min($s, $end)];
            $cursor = max($cursor, $e);
        }
        if ($cursor < $end) $blocks[] = [$cursor, $end];
        return array_filter($blocks, fn($b) => $b[1] > $b[0]);
    }

    public function index(): void
    {
        $this->guard('bookings');
        $where = ['1=1'];
        $p = [];
        $f = ['q' => trim((string)input('q', '')), 'status' => (string)input('status', ''), 'staff' => input_int('staff'), 'from' => (string)input('from', ''), 'to' => (string)input('to', ''), 'source' => (string)input('source', '')];
        if ($f['q'] !== '') {
            $where[] = '(b.code=? OR u.mobile LIKE ? OR u.name LIKE ? OR b.guest_name LIKE ?)';
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], en_digits($f['q'])) . '%';
            array_push($p, strtoupper($f['q']), $like, $like, $like);
        }
        if ($f['status'] !== '' && preg_match('/^[a-z_]+$/', $f['status'])) { $where[] = 'b.status=?'; $p[] = $f['status']; }
        if ($f['staff']) { $where[] = 'b.staff_id=?'; $p[] = $f['staff']; }
        if ($f['source'] !== '' && in_array($f['source'], ['online', 'walkin', 'phone', 'admin'], true)) { $where[] = 'b.source=?'; $p[] = $f['source']; }
        if ($g = Jalali::parse($f['from'])) { $where[] = 'b.start_at>=?'; $p[] = $g . ' 00:00:00'; }
        if ($g = Jalali::parse($f['to'])) { $where[] = 'b.start_at<=?'; $p[] = $g . ' 23:59:59'; }
        $sqlW = implode(' AND ', $where);
        $pg = paginate("SELECT COUNT(*) FROM bookings b LEFT JOIN users u ON u.id=b.user_id WHERE $sqlW", $p, 30);
        $rows = DB::all("SELECT b.*, u.name uname, u.mobile umobile, s.name sname, (SELECT GROUP_CONCAT(name SEPARATOR '، ') FROM booking_items WHERE booking_id=b.id) services
            FROM bookings b LEFT JOIN users u ON u.id=b.user_id JOIN staff s ON s.id=b.staff_id WHERE $sqlW ORDER BY b.start_at DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
        $this->view('bookings', ['pageTitle' => 'نوبت‌ها', 'rows' => $rows, 'pg' => $pg, 'f' => $f, 'staff' => DB::all('SELECT id,name FROM staff ORDER BY sort'),
            'topActions' => '<a class="btn btn--sm" href="' . url('admin/bookings/new') . '">' . icon('plus') . ' نوبت جدید</a>'], 'bookings');
    }

    public function create(): void
    {
        $this->guard('bookings');
        $this->view('booking-new', [
            'pageTitle' => 'ثبت نوبت حضوری / تلفنی', 'cats' => Catalog::categoriesWithServices(false), 'staff' => Catalog::activeStaff(false),
            'date' => any_date((string)input('date', '')) ?? date('Y-m-d'),
            'time' => preg_match('/^\d{2}:\d{2}$/', (string)input('time')) ? (string)input('time') : '', 'staffId' => input_int('staff'),
        ], 'bookings');
    }

    /** Placeholder "customer" for phone/walk-in bookings without a mobile (not a real number). */
    public const NO_MOBILE = '00000000000';

    public function store(): void
    {
        $me = $this->guard('bookings');
        $mobile = normalize_mobile((string)input('mobile'));
        $name = mb_substr(trim((string)input('name', '')), 0, 100);
        if (!$mobile && $name === '') { flash('error', 'موبایل یا دست‌کم نام مشتری را وارد کنید.'); redirect(url('admin/bookings/new')); }
        // Walk-in without a mobile: a shared placeholder record whose number can't receive SMS or log in;
        // the typed name is kept on the booking itself (guest bookings get no reminders or loyalty).
        $user = $mobile ? Auth::findOrCreateCustomer($mobile, $name ?: null) : Auth::findOrCreateCustomer(self::NO_MOBILE, 'مشتری بدون موبایل');
        $ids = array_values(array_filter(array_map('intval', (array)($_POST['services'] ?? []))));
        $date = (string)input('date');
        if ($g = Jalali::parse(fa_digits($date))) $date = $g;
        $nowMode = input('when') === 'now';
        $time = $nowMode ? date('H:i', (int)(ceil(time() / 300) * 300)) : (string)input('time');
        if ($nowMode) $date = date('Y-m-d');
        $res = BookingService::create([
            'user' => $user, 'staff_id' => input_int('staff'), 'service_ids' => $ids, 'date' => $date, 'time' => $time,
            'note' => (string)input('note', ''), 'source' => in_array(input('source'), ['walkin', 'phone'], true) ? input('source') : 'admin',
            'ignore_notice' => true, 'created_by' => (int)$me['id'], 'guests' => [],
        ]);
        if (!$res['ok']) { keep_old($_POST); flash('error', $res['error']); redirect(url('admin/bookings/new')); }
        $b = $res['bookings'][0];
        if (!$mobile) DB::update('bookings', ['guest_name' => $name ?: 'مشتری حضوری'], 'id=?', [$b['id']]);
        if ($nowMode) DB::update('bookings', ['status' => 'confirmed'], 'id=?', [$b['id']]);
        elseif ($mobile && !empty($_POST['notify'])) BookingService::notifyCreated($b);
        clear_old();
        log_activity('admin.booking.create', $b['code']);
        flash('ok', 'نوبت ثبت شد.');
        redirect(url('admin/bookings/' . $b['id']));
    }

    public function show(string $id): void
    {
        $this->guard('calendar');
        $b = $this->find((int)$id);
        $u = $b['user_id'] ? DB::find('users', (int)$b['user_id']) : null;
        $style = $u ? DB::all('SELECT sn.*, s.name sname FROM style_notes sn LEFT JOIN staff s ON s.id=sn.staff_id WHERE sn.user_id=? ORDER BY sn.id DESC LIMIT 5', [$u['id']]) : [];
        $history = $u ? DB::all("SELECT b.id, b.code, b.start_at, b.status, s.name sname FROM bookings b JOIN staff s ON s.id=b.staff_id WHERE b.user_id=? AND b.id<>? ORDER BY b.start_at DESC LIMIT 6", [$u['id'], $b['id']]) : [];
        $styleRef = null;
        if ($b['style_ref'] && preg_match('/^lookbook:(\d+)$/', $b['style_ref'], $m)) $styleRef = DB::find('gallery', (int)$m[1]);
        $this->view('booking', [
            'pageTitle' => 'نوبت ' . $b['code'], 'b' => $b, 'u' => $u, 'items' => BookingService::items((int)$b['id']), 'staff' => DB::find('staff', (int)$b['staff_id']),
            'allStaff' => Catalog::activeStaff(false), 'group' => BookingService::groupOf($b), 'style' => $style, 'history' => $history, 'styleRef' => $styleRef,
            'products' => DB::all('SELECT id, name FROM products WHERE active=1 ORDER BY featured DESC, name'),
            'pickup' => DB::one("SELECT * FROM orders WHERE booking_id=? AND fulfillment='pickup' AND status NOT IN ('cancelled')", [$b['id']]),
            'payments' => DB::all("SELECT * FROM payments WHERE purpose='booking' AND ref_id=? ORDER BY id DESC", [$b['id']]),
        ], 'bookings');
    }

    public function status(string $id): void
    {
        $me = $this->guard('calendar');
        $b = $this->find((int)$id);
        $to = (string)input('to');
        switch ($to) {
            case 'confirmed':
                if (!in_array($b['status'], ['pending', 'awaiting_payment', 'held'], true)) break;
                DB::update('bookings', ['status' => 'confirmed', 'hold_expires_at' => null, 'updated_at' => now()], 'id=?', [$b['id']]);
                if ($b['status'] === 'pending') BookingService::notifyCreated(DB::find('bookings', (int)$b['id']));
                break;
            case 'cancelled':
                if (!Auth::can('bookings')) abort(403);
                BookingService::cancel($b, mb_substr((string)input('reason', 'لغو توسط سالن'), 0, 200), true, (string)input('refund', '1') !== '0');
                break;
            case 'no_show':
                if (strtotime($b['start_at']) > time()) { flash('error', 'هنوز زمان نوبت نرسیده است.'); break; }
                if (!BookingService::noShow($b)) { flash('error', 'فقط نوبت تاییدشده یا در انتظار را می‌توان «نیامد» زد.'); redirect(url('admin/bookings/' . $b['id'])); }
                break;
            default:
                abort(422);
        }
        log_activity('admin.booking.' . $to, $b['code']);
        flash('ok', 'وضعیت نوبت به‌روز شد.');
        redirect(url('admin/bookings/' . $b['id']));
    }

    public function move(string $id): void
    {
        $this->guard('bookings');
        $b = $this->find((int)$id);
        $date = (string)input('date');
        if ($g = Jalali::parse(fa_digits($date))) $date = $g;
        $time = (string)input('time');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}$/', $time)) { flash('error', 'تاریخ یا ساعت نامعتبر است.'); redirect(url('admin/bookings/' . $b['id'])); }
        $r = BookingService::reschedule($b, input_int('staff') ?: (int)$b['staff_id'], strtotime("$date $time:00"), true);
        flash($r['ok'] ? 'ok' : 'error', $r['ok'] ? 'نوبت جابه‌جا شد و به مشتری پیامک شد.' : $r['error']);
        if ($r['ok']) log_activity('admin.booking.move', $b['code'] . ' → ' . $date . ' ' . $time);
        redirect(url('admin/bookings/' . $b['id']));
    }

    public function note(string $id): void
    {
        $this->guard('calendar');
        $b = $this->find((int)$id);
        DB::update('bookings', ['staff_note' => mb_substr(trim((string)input('staff_note', '')), 0, 1000) ?: null, 'updated_at' => now()], 'id=?', [$b['id']]);
        flash('ok', 'یادداشت ذخیره شد.');
        redirect(url('admin/bookings/' . $b['id']));
    }

    /** Close the visit: payment at the counter, style memory, product prescription. */
    public function complete(string $id): void
    {
        $me = $this->guard('calendar');
        $b = $this->find((int)$id);
        if (!in_array($b['status'], ['confirmed', 'pending', 'completed'], true)) { flash('error', 'این نوبت قابل تسویه نیست.'); redirect(url('admin/bookings/' . $b['id'])); }
        if ($b['status'] !== 'completed' && strtotime($b['start_at']) > time() + 1800) { flash('error', 'زمان این نوبت هنوز نرسیده است.'); redirect(url('admin/bookings/' . $b['id'])); }
        // Final price may be adjusted at the counter (extra work or discount).
        $final = $this->amount('final_total');
        // Only reception and above may change the price (commission, cashback and points follow it); logged old -> new.
        if ($final > 0 && $final !== (int)$b['total'] && $b['status'] !== 'completed' && Auth::can('bookings')) {
            log_activity('admin.booking.price', $b['code'] . ': ' . (int)$b['total'] . ' -> ' . $final);
            DB::update('bookings', ['total' => $final], 'id=?', [$b['id']]);
            $b['total'] = $final;
        }
        BookingService::complete($b);
        $staffRow = DB::find('staff', (int)$b['staff_id']);
        $notes = mb_substr(trim((string)input('style_notes', '')), 0, 2000);
        $photo = $this->upload('style_photo', 'style', null, 1200);
        if (($notes !== '' || $photo) && $b['user_id'] && !$b['guest_name']) {
            DB::insert('style_notes', ['user_id' => $b['user_id'], 'booking_id' => $b['id'], 'staff_id' => $b['staff_id'], 'notes' => $notes ?: null, 'photo' => $photo, 'created_at' => now()]);
        }
        $rx = array_slice(array_filter(array_map('intval', (array)($_POST['rx'] ?? []))), 0, 4);
        if ($rx && $b['user_id'] && !$b['guest_name'] && !DB::val('SELECT id FROM prescriptions WHERE booking_id=?', [$b['id']])) {
            Extras::prescribe(DB::find('bookings', (int)$b['id']), $rx);
        }
        // Pickup products attached to the booking are paid at the counter too.
        if ($o = DB::one("SELECT * FROM orders WHERE booking_id=? AND fulfillment='pickup' AND status IN ('processing','ready_pickup')", [$b['id']])) {
            if (!empty($_POST['pickup_paid'])) {
                DB::update('orders', ['status' => 'delivered', 'paid_at' => $o['paid_at'] ?: now(), 'staff_id' => $o['staff_id'] ?: $b['staff_id']], 'id=?', [$o['id']]);
                Orders::commission(DB::find('orders', (int)$o['id']));
                DB::run('UPDATE products p JOIN order_items oi ON oi.product_id=p.id SET p.sold_count=p.sold_count+oi.qty WHERE oi.order_id=?', [$o['id']]);
            } else {
                // Not bought at the visit: release the reserved stock instead of leaving the order open forever.
                Orders::cancel($o, 'در مراجعه خریداری نشد');
            }
        }
        log_activity('admin.booking.complete', $b['code']);
        flash('ok', 'نوبت تسویه شد' . ($rx ? '؛ نسخه مراقبتی بعدا پیامک می‌شود.' : '.'));
        redirect(url('admin/bookings/' . $b['id']));
    }

    /** Free starts for the admin form (ignores min notice). */
    public function apiSlots(): void
    {
        $this->guard('bookings');
        $ids = array_values(array_filter(array_map('intval', explode(',', (string)input('services', '')))));
        $date = (string)input('date', '');
        if ($g = Jalali::parse(fa_digits($date))) $date = $g;
        if (!$ids || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) json_out(['ok' => false, 'error' => 'خدمت و تاریخ را انتخاب کنید.'], 422);
        $staff = input_int('staff') ?: null;
        $out = [];
        foreach (Slots::forDay($ids, $date, $staff, false, true) as $hm => $sids) $out[] = ['time' => $hm, 'label' => fa_digits($hm), 'staff' => $sids];
        json_out(['ok' => true, 'slots' => $out, 'date' => $date, 'label' => Jalali::format($date, 'l j F')]);
    }

    public function apiCustomer(): void
    {
        $this->guard('bookings');
        $m = normalize_mobile((string)input('mobile'));
        if (!$m) json_out(['ok' => true, 'found' => false]);
        $u = DB::one('SELECT id, name, visits_count, no_show_count, trusted, wallet_balance, pref_drink, pref_mode, admin_note FROM users WHERE mobile=?', [$m]);
        if (!$u) json_out(['ok' => true, 'found' => false]);
        $last = DB::one("SELECT b.start_at, s.name sname, (SELECT GROUP_CONCAT(service_id) FROM booking_items WHERE booking_id=b.id) sids FROM bookings b JOIN staff s ON s.id=b.staff_id WHERE b.user_id=? AND b.status='completed' ORDER BY b.start_at DESC LIMIT 1", [$u['id']]);
        $note = DB::val('SELECT notes FROM style_notes WHERE user_id=? ORDER BY id DESC LIMIT 1', [$u['id']]);
        json_out(['ok' => true, 'found' => true, 'user' => $u, 'last' => $last ? ['label' => Jalali::format($last['start_at'], 'j F') . ' با ' . $last['sname'], 'services' => array_map('intval', explode(',', (string)$last['sids']))] : null, 'style' => $note]);
    }

    public function waitlist(): void
    {
        $this->guard('waitlist');
        $rows = DB::all("SELECT w.*, u.name uname, u.mobile umobile, s.name sname FROM waitlist w JOIN users u ON u.id=w.user_id LEFT JOIN staff s ON s.id=w.staff_id WHERE w.day>=? ORDER BY w.day, w.id", [date('Y-m-d')]);
        $names = [];
        foreach (DB::all('SELECT id, name FROM services') as $s) $names[(int)$s['id']] = $s['name'];
        $this->view('waitlist', ['pageTitle' => 'لیست انتظار', 'rows' => $rows, 'names' => $names], 'waitlist');
    }
}
