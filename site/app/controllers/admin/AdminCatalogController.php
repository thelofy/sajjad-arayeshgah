<?php
declare(strict_types=1);

/** Services, categories, barbers, working hours, time off, holidays and off-peak rules. */
final class AdminCatalogController extends AdminBase
{
    private function time(string $v): ?string
    {
        $v = trim(en_digits($v));
        if (!preg_match('/^(\d{1,2}):(\d{2})$/', $v, $m) || (int)$m[1] > 23 || (int)$m[2] > 59) return null;
        return sprintf('%02d:%02d:00', $m[1], $m[2]);
    }

    private function uniqueSlug(string $table, string $name, int $id = 0): string
    {
        $base = slugify($name) ?: 'item';
        $slug = $base;
        for ($i = 2; DB::val("SELECT COUNT(*) FROM $table WHERE slug=? AND id<>?", [$slug, $id]); $i++) $slug = $base . '-' . $i;
        return $slug;
    }

    // ---------------- services ----------------
    public function services(): void
    {
        $this->guard('services');
        if (is_post()) {
            $id = input_int('id');
            $act = (string)input('act');
            if ($act === 'toggle') {
                DB::run('UPDATE services SET active=1-active WHERE id=?', [$id]);
            } elseif ($act === 'delete') {
                if (DB::val('SELECT COUNT(*) FROM booking_items WHERE service_id=?', [$id])) {
                    DB::update('services', ['active' => 0], 'id=?', [$id]);
                    flash('warn', 'این خدمت سابقه نوبت دارد؛ به‌جای حذف، غیرفعال شد.');
                } else {
                    DB::run('DELETE FROM staff_services WHERE service_id=?', [$id]);
                    DB::run('DELETE FROM services WHERE id=?', [$id]);
                    flash('ok', 'حذف شد.');
                }
            } elseif ($act === 'sort') {
                foreach ((array)($_POST['sort'] ?? []) as $sid => $v) DB::update('services', ['sort' => (int)$v], 'id=?', [(int)$sid]);
                flash('ok', 'ترتیب ذخیره شد.');
            }
            log_activity('admin.services.' . $act, '#' . $id);
            redirect(url('admin/services'));
        }
        $cats = DB::all('SELECT * FROM service_categories ORDER BY sort, id');
        $rows = DB::all('SELECT s.*, (SELECT COUNT(*) FROM staff_services ss WHERE ss.service_id=s.id) staff_count FROM services s ORDER BY s.sort, s.id');
        $this->view('services', ['pageTitle' => 'خدمات و قیمت', 'cats' => $cats, 'rows' => $rows,
            'topActions' => '<a class="btn btn--sm" href="' . url('admin/services/new') . '">' . icon('plus') . ' خدمت جدید</a>'], 'services');
    }

    public function categories(): void
    {
        $this->guard('services');
        $act = (string)input('act');
        $id = input_int('id');
        $name = mb_substr(trim((string)input('name', '')), 0, 100);
        if ($act === 'add' && $name !== '') {
            DB::insert('service_categories', ['name' => $name, 'sort' => (int)DB::val('SELECT COALESCE(MAX(sort),0)+1 FROM service_categories'), 'active' => 1]);
        } elseif ($act === 'rename' && $name !== '') {
            DB::update('service_categories', ['name' => $name, 'sort' => input_int('sort')], 'id=?', [$id]);
        } elseif ($act === 'delete') {
            DB::run('UPDATE services SET category_id=NULL WHERE category_id=?', [$id]);
            DB::run('DELETE FROM service_categories WHERE id=?', [$id]);
        }
        flash('ok', 'دسته‌ها به‌روز شد.');
        redirect(url('admin/services'));
    }

    public function service(string $id = ''): void
    {
        $this->guard('services');
        $s = $id !== '' ? DB::find('services', (int)$id) : null;
        if ($id !== '' && !$s) abort(404);
        $staff = DB::all('SELECT id, name FROM staff ORDER BY sort, id');
        if (is_post()) {
            $name = mb_substr(trim((string)input('name', '')), 0, 150);
            $dur = max(5, min(600, input_int('duration_min', 30)));
            if ($name === '') { flash('error', 'نام خدمت را وارد کنید.'); redirect(url($s ? 'admin/services/' . $s['id'] : 'admin/services/new')); }
            $dm = (string)input('deposit_mode', 'inherit');
            $data = [
                'name' => $name,
                'category_id' => input_int('category_id') ?: null,
                'description' => mb_substr(trim((string)input('description', '')), 0, 2000) ?: null,
                'duration_min' => $dur,
                'buffer_min' => max(0, min(120, input_int('buffer_min'))),
                'price' => $this->amount('price'),
                'price_from' => $this->checkbox('price_from'),
                'deposit_mode' => in_array($dm, ['inherit', 'none', 'fixed', 'percent'], true) ? $dm : 'inherit',
                'deposit_value' => $dm === 'fixed' ? $this->amount('deposit_value') : min(100, input_int('deposit_value')),
                'related_products' => implode(',', array_filter(array_map('intval', (array)($_POST['related'] ?? [])))) ?: null,
                'active' => $this->checkbox('active'),
                'online' => $this->checkbox('online'),
                'sort' => input_int('sort'),
            ];
            $data['image'] = $this->upload('image', 'services', $s['image'] ?? null, 1200);
            DB::tx(function () use (&$s, $data, $staff) {
                if ($s) {
                    if ($s['name'] !== $data['name']) $data['slug'] = $this->uniqueSlug('services', $data['name'], (int)$s['id']);
                    DB::update('services', $data, 'id=?', [$s['id']]);
                    $sid = (int)$s['id'];
                } else {
                    $data['slug'] = $this->uniqueSlug('services', $data['name']);
                    $data['created_at'] = now();
                    $sid = DB::insert('services', $data);
                }
                DB::run('DELETE FROM staff_services WHERE service_id=?', [$sid]);
                $sel = array_map('intval', (array)($_POST['staff'] ?? []));
                foreach ($staff as $st) {
                    if (!in_array((int)$st['id'], $sel, true)) continue;
                    $po = trim((string)($_POST['po'][$st['id']] ?? ''));
                    $do = trim(en_digits((string)($_POST['do'][$st['id']] ?? '')));
                    DB::insert('staff_services', [
                        'staff_id' => $st['id'], 'service_id' => $sid,
                        'price_override' => $po === '' ? null : (int)preg_replace('/\D/', '', en_digits($po)),
                        'duration_override' => $do === '' ? null : max(5, min(600, (int)$do)),
                    ]);
                }
                $s = ['id' => $sid];
            });
            log_activity('admin.service.save', '#' . $s['id']);
            flash('ok', 'خدمت ذخیره شد.');
            redirect(url('admin/services/' . $s['id']));
        }
        $links = $s ? DB::all('SELECT * FROM staff_services WHERE service_id=?', [$s['id']]) : [];
        $this->view('service', [
            'pageTitle' => $s ? $s['name'] : 'خدمت جدید', 's' => $s,
            'cats' => DB::all('SELECT id, name FROM service_categories ORDER BY sort'),
            'staff' => $staff,
            'links' => array_column($links, null, 'staff_id'),
            'products' => DB::all('SELECT id, name FROM products WHERE active=1 ORDER BY name'),
        ], 'services');
    }

    // ---------------- staff ----------------
    public function staffList(): void
    {
        $this->guard('staff');
        if (is_post()) {
            $id = input_int('id');
            if (input('act') === 'toggle') DB::run('UPDATE staff SET active=1-active WHERE id=?', [$id]);
            if (input('act') === 'online') DB::run('UPDATE staff SET accepts_online=1-accepts_online WHERE id=?', [$id]);
            log_activity('admin.staff.' . input('act'), '#' . $id);
            redirect(url('admin/staff'));
        }
        $rows = DB::all("SELECT s.*, u.mobile umobile,
            (SELECT COUNT(*) FROM bookings b WHERE b.staff_id=s.id AND b.status IN ('confirmed','pending','awaiting_payment') AND b.start_at>=NOW()) upcoming,
            (SELECT COUNT(*) FROM staff_services ss WHERE ss.staff_id=s.id) svc
            FROM staff s LEFT JOIN users u ON u.id=s.user_id ORDER BY s.sort, s.id");
        $this->view('staff-list', ['pageTitle' => 'آرایشگرها', 'rows' => $rows,
            'topActions' => '<a class="btn btn--sm" href="' . url('admin/staff/new') . '">' . icon('plus') . ' آرایشگر جدید</a>'], 'staff');
    }

    public function staff(string $id = ''): void
    {
        $this->guard('staff');
        $st = $id !== '' ? DB::find('staff', (int)$id) : null;
        if ($id !== '' && !$st) abort(404);
        $services = DB::all('SELECT id, name, price, duration_min FROM services ORDER BY sort, id');
        if (is_post()) {
            $name = mb_substr(trim((string)input('name', '')), 0, 100);
            if ($name === '') { flash('error', 'نام را وارد کنید.'); redirect(url($st ? 'admin/staff/' . $st['id'] : 'admin/staff/new')); }
            $uid = input_int('user_id') ?: null;
            if ($uid && DB::val('SELECT COUNT(*) FROM staff WHERE user_id=? AND id<>?', [$uid, (int)($st['id'] ?? 0)])) {
                flash('error', 'این حساب کاربری به آرایشگر دیگری وصل است.');
                $uid = $st['user_id'] ?? null;
            }
            $ig = ltrim(trim((string)input('instagram', '')), '@');
            $data = [
                'name' => $name,
                'title' => mb_substr(trim((string)input('title', '')), 0, 120) ?: null,
                'bio' => mb_substr(trim((string)input('bio', '')), 0, 2000) ?: null,
                'specialties' => mb_substr(trim((string)input('specialties', '')), 0, 255) ?: null,
                'instagram' => preg_match('/^[A-Za-z0-9._]{1,60}$/', $ig) ? $ig : null,
                'chair_no' => mb_substr(trim(en_digits((string)input('chair_no', ''))), 0, 10) ?: null,
                'commission_service_pct' => max(0, min(100, (float)en_digits((string)input('commission_service_pct', '0')))),
                'commission_product_pct' => max(0, min(100, (float)en_digits((string)input('commission_product_pct', '0')))),
                'accepts_online' => $this->checkbox('accepts_online'),
                'active' => $this->checkbox('active'),
                'sort' => input_int('sort'),
                'user_id' => $uid,
            ];
            $data['photo'] = $this->upload('photo', 'staff', $st['photo'] ?? null, 900);
            $newId = DB::tx(function () use ($st, $data, $services) {
                if ($st) {
                    if ($st['name'] !== $data['name']) $data['slug'] = $this->uniqueSlug('staff', $data['name'], (int)$st['id']);
                    DB::update('staff', $data, 'id=?', [$st['id']]);
                    $sid = (int)$st['id'];
                } else {
                    $data['slug'] = $this->uniqueSlug('staff', $data['name']);
                    $data['created_at'] = now();
                    $sid = DB::insert('staff', $data);
                    // Sensible default hours so the new barber is bookable immediately.
                    for ($w = 0; $w <= 5; $w++) DB::insert('staff_hours', ['staff_id' => $sid, 'weekday' => $w, 'start_time' => '10:00:00', 'end_time' => '21:00:00', 'kind' => 'work']);
                }
                DB::run('DELETE FROM staff_services WHERE staff_id=?', [$sid]);
                $sel = array_map('intval', (array)($_POST['services'] ?? []));
                foreach ($services as $sv) {
                    if (!in_array((int)$sv['id'], $sel, true)) continue;
                    $po = trim((string)($_POST['po'][$sv['id']] ?? ''));
                    $do = trim(en_digits((string)($_POST['do'][$sv['id']] ?? '')));
                    DB::insert('staff_services', [
                        'staff_id' => $sid, 'service_id' => $sv['id'],
                        'price_override' => $po === '' ? null : (int)preg_replace('/\D/', '', en_digits($po)),
                        'duration_override' => $do === '' ? null : max(5, min(600, (int)$do)),
                    ]);
                }
                return $sid;
            });
            log_activity('admin.staff.save', '#' . $newId);
            flash('ok', 'ذخیره شد.');
            redirect(url('admin/staff/' . $newId));
        }
        $hours = [];
        if ($st) foreach (DB::all('SELECT * FROM staff_hours WHERE staff_id=? ORDER BY start_time', [$st['id']]) as $h) $hours[(int)$h['weekday']][$h['kind']][] = $h;
        $this->view('staff', [
            'pageTitle' => $st ? $st['name'] : 'آرایشگر جدید', 'st' => $st, 'services' => $services, 'hours' => $hours,
            'links' => $st ? array_column(DB::all('SELECT * FROM staff_services WHERE staff_id=?', [$st['id']]), null, 'service_id') : [],
            'users' => DB::all("SELECT id, name, mobile FROM users WHERE role IN ('barber','manager','admin','reception') ORDER BY name"),
            'timeoff' => $st ? DB::all('SELECT * FROM staff_timeoff WHERE staff_id=? AND ends_at>=NOW() ORDER BY starts_at', [$st['id']]) : [],
            'topActions' => $st ? '<a class="btn btn--sm btn--ghost" href="' . url('barbers/' . $st['slug']) . '" target="_blank" rel="noopener">صفحه عمومی</a>' : '',
        ], 'staff');
    }

    public function hours(string $id): void
    {
        $this->guard('staff');
        $st = DB::find('staff', (int)$id) ?: abort(404);
        $rows = [];
        for ($w = 0; $w <= 6; $w++) {
            $d = $_POST['h'][$w] ?? [];
            if (empty($d['on'])) continue;
            $s = $this->time((string)($d['start'] ?? ''));
            $e = $this->time((string)($d['end'] ?? ''));
            if (!$s || !$e || $e <= $s) { flash('error', 'ساعت ' . weekday_name($w) . ' نامعتبر است.'); redirect(url('admin/staff/' . $st['id'] . '#hours')); }
            $rows[] = [$w, $s, $e, 'work'];
            $bs = $this->time((string)($d['bstart'] ?? ''));
            $be = $this->time((string)($d['bend'] ?? ''));
            if ($bs && $be && $be > $bs && $bs >= $s && $be <= $e) $rows[] = [$w, $bs, $be, 'break'];
        }
        DB::tx(function () use ($st, $rows) {
            DB::run('DELETE FROM staff_hours WHERE staff_id=?', [$st['id']]);
            foreach ($rows as [$w, $s, $e, $k]) DB::insert('staff_hours', ['staff_id' => $st['id'], 'weekday' => $w, 'start_time' => $s, 'end_time' => $e, 'kind' => $k]);
        });
        log_activity('admin.staff.hours', '#' . $st['id']);
        flash('ok', 'ساعت کاری ذخیره شد.');
        redirect(url('admin/staff/' . $st['id'] . '#hours'));
    }

    public function timeoff(string $id): void
    {
        $this->guard('staff');
        $st = DB::find('staff', (int)$id) ?: abort(404);
        if (input('act') === 'delete') {
            DB::run('DELETE FROM staff_timeoff WHERE id=? AND staff_id=?', [input_int('tid'), $st['id']]);
            flash('ok', 'حذف شد.');
            redirect(url('admin/staff/' . $st['id'] . '#timeoff'));
        }
        $d1 = Jalali::parse((string)input('from', ''));
        $d2 = Jalali::parse((string)input('to', '')) ?: $d1;
        $t1 = $this->time((string)input('from_t', '')) ?? '00:00:00';
        $t2 = $this->time((string)input('to_t', '')) ?? '23:59:00';
        if (!$d1 || !$d2 || "$d2 $t2" <= "$d1 $t1") { flash('error', 'بازه مرخصی نامعتبر است.'); redirect(url('admin/staff/' . $st['id'] . '#timeoff')); }
        DB::insert('staff_timeoff', ['staff_id' => $st['id'], 'starts_at' => "$d1 $t1", 'ends_at' => "$d2 $t2", 'reason' => mb_substr(trim((string)input('reason', '')), 0, 255) ?: null]);
        $clash = (int)DB::val("SELECT COUNT(*) FROM bookings WHERE staff_id=? AND status IN ('confirmed','pending','awaiting_payment') AND start_at<? AND end_at>?", [$st['id'], "$d2 $t2", "$d1 $t1"]);
        flash($clash ? 'warn' : 'ok', $clash ? 'مرخصی ثبت شد، اما ' . fa_digits($clash) . ' نوبت در این بازه هست؛ آن‌ها را جابه‌جا یا لغو کنید.' : 'مرخصی ثبت شد.');
        log_activity('admin.staff.timeoff', '#' . $st['id']);
        redirect(url('admin/staff/' . $st['id'] . '#timeoff'));
    }

    // ---------------- holidays ----------------
    public function holidays(): void
    {
        $this->guard('services');
        if (is_post()) {
            if (input('act') === 'delete') {
                DB::run('DELETE FROM holidays WHERE id=?', [input_int('id')]);
            } else {
                $d = Jalali::parse((string)input('day', ''));
                if (!$d) { flash('error', 'تاریخ نامعتبر است.'); redirect(url('admin/holidays')); }
                if (!DB::val('SELECT COUNT(*) FROM holidays WHERE day=?', [$d])) DB::insert('holidays', ['day' => $d, 'title' => mb_substr(trim((string)input('title', '')), 0, 150) ?: null]);
                $n = (int)DB::val("SELECT COUNT(*) FROM bookings WHERE DATE(start_at)=? AND status IN ('confirmed','pending','awaiting_payment')", [$d]);
                if ($n) flash('warn', fa_digits($n) . ' نوبت در این روز ثبت شده؛ با مشتری‌ها هماهنگ کنید.');
            }
            log_activity('admin.holidays');
            flash('ok', 'ذخیره شد.');
            redirect(url('admin/holidays'));
        }
        $this->view('holidays', ['pageTitle' => 'تعطیلات سالن', 'rows' => DB::all('SELECT * FROM holidays WHERE day >= CURDATE() - INTERVAL 30 DAY ORDER BY day')], 'holidays');
    }

    // ---------------- off-peak ----------------
    public function offpeak(): void
    {
        $this->guard('services');
        if (is_post()) {
            $act = (string)input('act');
            $id = input_int('id');
            if ($act === 'delete') DB::run('DELETE FROM offpeak_rules WHERE id=?', [$id]);
            elseif ($act === 'toggle') DB::run('UPDATE offpeak_rules SET active=1-active WHERE id=?', [$id]);
            else {
                $s = $this->time((string)input('start', ''));
                $e = $this->time((string)input('end', ''));
                $wd = (string)input('weekday', '');
                $day = trim((string)input('day', '')) !== '' ? Jalali::parse((string)input('day')) : null;
                $title = mb_substr(trim((string)input('title', '')), 0, 150);
                if (!$s || !$e || $e <= $s || $title === '') { flash('error', 'عنوان و بازه ساعت را درست وارد کنید.'); redirect(url('admin/offpeak')); }
                DB::insert('offpeak_rules', ['title' => $title, 'weekday' => $wd === '' ? null : max(0, min(6, (int)$wd)), 'day' => $day ?: null,
                    'start_time' => $s, 'end_time' => $e, 'discount_pct' => max(1, min(90, input_int('pct', 10))), 'active' => 1]);
            }
            log_activity('admin.offpeak.' . ($act ?: 'add'));
            flash('ok', 'ذخیره شد.');
            redirect(url('admin/offpeak'));
        }
        $this->view('offpeak', ['pageTitle' => 'تخفیف ساعت‌های خلوت', 'rows' => DB::all('SELECT * FROM offpeak_rules ORDER BY active DESC, weekday, start_time')], 'offpeak');
    }
}
