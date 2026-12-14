<?php
declare(strict_types=1);

final class AdminCustomerController extends AdminBase
{
    private function customer(int $id): array
    {
        $u = DB::one("SELECT * FROM users WHERE id=? AND role='customer'", [$id]);
        if (!$u) abort(404);
        return $u;
    }

    private function filters(): array
    {
        $q = trim(en_digits((string)input('q', '')));
        $seg = (string)input('seg', '');
        $where = ["u.role='customer'"];
        $p = [];
        if ($q !== '') { $where[] = '(u.mobile LIKE ? OR u.name LIKE ?)'; $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%'; array_push($p, $like, $like); }
        switch ($seg) {
            case 'vip': $where[] = 'u.visits_count>=10'; break;
            case 'trusted': $where[] = 'u.trusted=1'; break;
            case 'noshow': $where[] = 'u.no_show_count>0'; break;
            case 'lost': $where[] = 'u.last_visit_at < ?'; $p[] = date('Y-m-d', strtotime('-60 days')); break;
            case 'new': $where[] = 'u.created_at >= ?'; $p[] = date('Y-m-d', strtotime('-30 days')); break;
            case 'birthday': $where[] = 'MONTH(u.birth_date)=MONTH(CURDATE())'; break;
        }
        return [implode(' AND ', $where), $p, $q, $seg];
    }

    public function index(): void
    {
        $this->guard('customers');
        [$w, $p, $q, $seg] = $this->filters();
        $pg = paginate("SELECT COUNT(*) FROM users u WHERE $w", $p, 30);
        $rows = DB::all("SELECT u.* FROM users u WHERE $w ORDER BY u.last_visit_at IS NULL, u.last_visit_at DESC, u.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
        $this->view('customers', ['pageTitle' => 'مشتری‌ها', 'rows' => $rows, 'pg' => $pg, 'q' => $q, 'seg' => $seg,
            'topActions' => '<a class="btn btn--sm btn--ghost" href="' . url('admin/customers/export', array_filter(['q' => $q, 'seg' => $seg])) . '">' . icon('download') . ' خروجی Excel</a>'], 'customers');
    }

    public function export(): void
    {
        $this->guard('customers');
        if (!Auth::can('reports')) abort(403);
        [$w, $p] = $this->filters();
        log_activity('admin.customers.export');
        $rows = DB::all("SELECT u.name, u.mobile, u.visits_count, u.no_show_count, u.wallet_balance, u.points, u.last_visit_at, u.created_at FROM users u WHERE $w ORDER BY u.id", $p);
        $this->csv('customers-' . date('Ymd') . '.csv', ['نام', 'موبایل', 'مراجعه', 'عدم حضور', 'کیف پول', 'امتیاز', 'آخرین مراجعه', 'عضویت'], $rows);
    }

    public function show(string $id): void
    {
        $this->guard('customers');
        $u = $this->customer((int)$id);
        $this->view('customer', [
            'pageTitle' => $u['name'] ?: fa_digits($u['mobile']), 'u' => $u,
            'bookings' => DB::all("SELECT b.*, s.name sname, (SELECT GROUP_CONCAT(name SEPARATOR '، ') FROM booking_items WHERE booking_id=b.id) services FROM bookings b JOIN staff s ON s.id=b.staff_id WHERE b.user_id=? ORDER BY b.start_at DESC LIMIT 30", [$u['id']]),
            'orders' => DB::all('SELECT * FROM orders WHERE user_id=? ORDER BY id DESC LIMIT 20', [$u['id']]),
            'tx' => DB::all('SELECT * FROM wallet_tx WHERE user_id=? ORDER BY id DESC LIMIT 20', [$u['id']]),
            'style' => DB::all('SELECT sn.*, s.name sname FROM style_notes sn LEFT JOIN staff s ON s.id=sn.staff_id WHERE sn.user_id=? ORDER BY sn.id DESC', [$u['id']]),
            'membership' => BookingService::activeMembership((int)$u['id']),
            'spent' => (int)DB::val("SELECT COALESCE(SUM(total),0) FROM bookings WHERE user_id=? AND status='completed'", [$u['id']]) + (int)DB::val("SELECT COALESCE(SUM(total),0) FROM orders WHERE user_id=? AND paid_at IS NOT NULL AND status NOT IN ('cancelled','refunded')", [$u['id']]),
            'staffList' => DB::all('SELECT id,name FROM staff WHERE active=1 ORDER BY sort'),
            'topActions' => Auth::can('bookings') ? '<a class="btn btn--sm" href="' . url('admin/bookings/new') . '">' . icon('plus') . ' نوبت</a>' : '',
        ], 'customers');
    }

    public function update(string $id): void
    {
        $this->guard('customers');
        $u = $this->customer((int)$id);
        $birth = trim((string)input('birth', ''));
        DB::update('users', [
            'name' => mb_substr(trim((string)input('name', '')), 0, 100) ?: null,
            'birth_date' => $birth !== '' ? (Jalali::parse($birth) ?: $u['birth_date']) : null,
            'admin_note' => mb_substr(trim((string)input('admin_note', '')), 0, 500) ?: null,
            'trusted' => $this->checkbox('trusted'),
            'sms_opt_in' => $this->checkbox('sms_opt_in'),
            'status' => input('status') === 'blocked' ? 'blocked' : 'active',
            'updated_at' => now(),
        ], 'id=?', [$u['id']]);
        log_activity('admin.customer.update', '#' . $u['id']);
        flash('ok', 'ذخیره شد.');
        redirect(url('admin/customers/' . $u['id']));
    }

    private const STAFF_WALLET_MAX = 2000000;
    private const STAFF_WALLET_DAY = 5000000;

    public function wallet(string $id): void
    {
        $me = $this->guard('customers');
        if (!Auth::can('payments') && $me['role'] !== 'admin') abort(403, 'تغییر کیف پول فقط برای مدیر مجاز است.');
        $u = $this->customer((int)$id);
        $amount = $this->amount('amount') * (input('dir') === 'sub' ? -1 : 1);
        $reason = mb_substr(trim((string)input('reason', '')), 0, 200);
        $wallet = input('wallet') === 'shop' ? 'shop' : 'main';
        if ($amount === 0 || $reason === '') { flash('error', 'مبلغ و توضیح را وارد کنید.'); redirect(url('admin/customers/' . $u['id'])); }
        // Wallet money is spendable: staff other than the owner get a cap (each adjustment and per day).
        if ($amount > 0 && $me['role'] !== 'admin') {
            $today = (int)DB::val("SELECT COALESCE(SUM(amount),0) FROM wallet_tx WHERE ref_type='admin' AND created_by=? AND amount>0 AND created_at>=?", [$me['id'], date('Y-m-d 00:00:00')]);
            if ($amount > self::STAFF_WALLET_MAX || $today + $amount > self::STAFF_WALLET_DAY) {
                flash('error', 'افزایش بیش از ' . money(self::STAFF_WALLET_MAX) . ' در هر بار یا ' . money(self::STAFF_WALLET_DAY) . ' در روز فقط با مدیر کل است.');
                redirect(url('admin/customers/' . $u['id']));
            }
        }
        try {
            Wallet::move((int)$u['id'], $amount, $reason . ' (توسط سالن)', $wallet, 'admin', null, (int)$me['id']);
            log_activity('admin.wallet', '#' . $u['id'] . ' ' . $amount . ' ' . $wallet);
            flash('ok', 'کیف پول به‌روز شد.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect(url('admin/customers/' . $u['id']));
    }

    public function sms(string $id): void
    {
        $this->guard('customers');
        $u = $this->customer((int)$id);
        $text = trim((string)input('text', ''));
        if ($text === '' || mb_strlen($text) > 600) { flash('error', 'متن پیامک خالی یا طولانی است.'); redirect(url('admin/customers/' . $u['id'])); }
        if (!RateLimiter::hit('admsms|' . Auth::id(), 60, 3600)) { flash('error', 'ارسال زیاد؛ کمی بعد.'); redirect(url('admin/customers/' . $u['id'])); }
        $ok = Sms::raw($u['mobile'], $text);
        log_activity('admin.sms', '#' . $u['id']);
        flash($ok ? 'ok' : 'error', $ok ? 'پیامک ارسال شد.' : 'ارسال ناموفق بود؛ تنظیمات پنل پیامک را بررسی کنید.');
        redirect(url('admin/customers/' . $u['id']));
    }

    public function style(string $id): void
    {
        $this->guard('customers');
        $u = $this->customer((int)$id);
        $notes = mb_substr(trim((string)input('notes', '')), 0, 2000);
        $photo = $this->upload('photo', 'style', null, 1200);
        if ($notes === '' && !$photo) { flash('error', 'یادداشت یا عکس را وارد کنید.'); redirect(url('admin/customers/' . $u['id'])); }
        DB::insert('style_notes', ['user_id' => $u['id'], 'staff_id' => input_int('staff') ?: null, 'notes' => $notes, 'photo' => $photo, 'created_at' => now()]);
        flash('ok', 'به حافظه استایل اضافه شد.');
        redirect(url('admin/customers/' . $u['id']));
    }
}
