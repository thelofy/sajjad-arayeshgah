<?php
declare(strict_types=1);

/** Products, orders, coupons, gift cards, memberships and chair QR codes. */
final class AdminShopController extends AdminBase
{
    private const ORDER_FLOW = ['paid', 'processing', 'shipped', 'ready_pickup', 'delivered'];

    private function uniqueSlug(string $table, string $name, int $id = 0): string
    {
        $base = slugify($name) ?: 'item';
        $slug = $base;
        for ($i = 2; DB::val("SELECT COUNT(*) FROM $table WHERE slug=? AND id<>?", [$slug, $id]); $i++) $slug = $base . '-' . $i;
        return $slug;
    }

    private function dt(string $k, string $time): ?string
    {
        $d = Jalali::parse((string)input($k, ''));
        return $d ? "$d $time" : null;
    }

    // ---------------- products ----------------
    public function products(): void
    {
        $this->guard('shop');
        if (is_post()) {
            $id = input_int('id');
            $act = (string)input('act');
            if ($act === 'toggle') DB::run('UPDATE products SET active=1-active WHERE id=?', [$id]);
            if ($act === 'feature') DB::run('UPDATE products SET featured=1-featured WHERE id=?', [$id]);
            if ($act === 'stock') DB::update('products', ['stock' => max(0, input_int('stock')), 'updated_at' => now()], 'id=?', [$id]);
            log_activity('admin.product.' . $act, '#' . $id);
            back();
        }
        $q = trim((string)input('q', ''));
        $f = (string)input('f', '');
        $where = ['1=1'];
        $p = [];
        if ($q !== '') { $where[] = '(p.name LIKE ? OR p.brand LIKE ? OR p.sku LIKE ?)'; $l = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%'; array_push($p, $l, $l, $l); }
        if ($f === 'low') { $where[] = 'p.stock <= ?'; $p[] = Settings::int('low_stock_threshold', 3); }
        if ($f === 'off') $where[] = 'p.active=0';
        $w = implode(' AND ', $where);
        $pg = paginate("SELECT COUNT(*) FROM products p WHERE $w", $p, 30);
        $rows = DB::all("SELECT p.*, c.name cname FROM products p LEFT JOIN product_categories c ON c.id=p.category_id WHERE $w ORDER BY p.active DESC, p.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
        $this->view('products', ['pageTitle' => 'محصولات', 'rows' => $rows, 'pg' => $pg, 'q' => $q, 'f' => $f,
            'cats' => DB::all('SELECT * FROM product_categories ORDER BY sort, id'),
            'topActions' => '<a class="btn btn--sm" href="' . url('admin/products/new') . '">' . icon('plus') . ' محصول جدید</a>'], 'products');
    }

    public function categories(): void
    {
        $this->guard('shop');
        if (is_post()) {
            $act = (string)input('act');
            $id = input_int('id');
            $name = mb_substr(trim((string)input('name', '')), 0, 100);
            if ($act === 'add' && $name !== '') {
                DB::insert('product_categories', ['name' => $name, 'slug' => $this->uniqueSlug('product_categories', $name), 'sort' => (int)DB::val('SELECT COALESCE(MAX(sort),0)+1 FROM product_categories'), 'active' => 1]);
            } elseif ($act === 'rename' && $name !== '') {
                DB::update('product_categories', ['name' => $name, 'sort' => input_int('sort'), 'active' => $this->checkbox('active')], 'id=?', [$id]);
            } elseif ($act === 'delete') {
                DB::run('UPDATE products SET category_id=NULL WHERE category_id=?', [$id]);
                DB::run('DELETE FROM product_categories WHERE id=?', [$id]);
            }
            flash('ok', 'دسته‌ها به‌روز شد.');
        }
        redirect(url('admin/products'));
    }

    public function product(string $id = ''): void
    {
        $this->guard('shop');
        $p = $id !== '' ? DB::find('products', (int)$id) : null;
        if ($id !== '' && !$p) abort(404);
        if (is_post()) {
            if (input('act') === 'delete' && $p) {
                if (DB::val('SELECT COUNT(*) FROM order_items WHERE product_id=?', [$p['id']])) {
                    DB::update('products', ['active' => 0], 'id=?', [$p['id']]);
                    flash('warn', 'این محصول سابقه فروش دارد؛ به‌جای حذف، غیرفعال شد.');
                } else {
                    DB::run('DELETE FROM products WHERE id=?', [$p['id']]);
                    flash('ok', 'محصول حذف شد.');
                }
                log_activity('admin.product.delete', '#' . $p['id']);
                redirect(url('admin/products'));
            }
            $name = mb_substr(trim((string)input('name', '')), 0, 180);
            if ($name === '' || $this->amount('price') <= 0) { flash('error', 'نام و قیمت محصول را وارد کنید.'); redirect(url($p ? 'admin/products/' . $p['id'] : 'admin/products/new')); }
            $sale = $this->amount('sale_price');
            $pick = fn(string $k, array $allowed) => implode(',', array_intersect((array)($_POST[$k] ?? []), $allowed)) ?: null;
            $data = [
                'name' => $name,
                'category_id' => input_int('category_id') ?: null,
                'brand' => mb_substr(trim((string)input('brand', '')), 0, 100) ?: null,
                'sku' => mb_substr(trim((string)input('sku', '')), 0, 60) ?: null,
                'short_desc' => mb_substr(trim((string)input('short_desc', '')), 0, 300) ?: null,
                'description' => mb_substr(trim((string)input('description', '')), 0, 8000) ?: null,
                'how_to_use' => mb_substr(trim((string)input('how_to_use', '')), 0, 2000) ?: null,
                'price' => $this->amount('price'),
                'sale_price' => $sale > 0 && $sale < $this->amount('price') ? $sale : null,
                'stock' => max(0, input_int('stock')),
                'hair_types' => $pick('hair_types', ['straight', 'wavy', 'curly', 'thin']),
                'finish' => in_array(input('finish'), ['matte', 'natural', 'shine'], true) ? input('finish') : null,
                'hold' => in_array(input('hold'), ['light', 'medium', 'strong'], true) ? input('hold') : null,
                'weight_g' => input_int('weight_g') ?: null,
                'featured' => $this->checkbox('featured'),
                'active' => $this->checkbox('active'),
                'updated_at' => now(),
            ];
            $data['image'] = $this->upload('image', 'products', $p['image'] ?? null, 1200);
            // Gallery: keep the ones not removed, append new uploads.
            $gal = array_values(array_filter(array_map('trim', explode(',', (string)($p['gallery'] ?? '')))));
            $remove = (array)($_POST['gal_remove'] ?? []);
            foreach ($gal as $i => $g) if (in_array($g, $remove, true)) { if (!str_starts_with($g, 'assets/')) Upload::delete($g); unset($gal[$i]); }
            $files = $_FILES['gallery'] ?? null;
            if ($files && is_array($files['name'])) {
                foreach (array_keys($files['name']) as $i) {
                    if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE || count($gal) >= 8) continue;
                    try {
                        $one = ['name' => $files['name'][$i], 'type' => $files['type'][$i], 'tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i]];
                        if ($path = Upload::image($one, 'products', 1200)) $gal[] = $path;
                    } catch (RuntimeException $e) {
                        flash('error', $e->getMessage());
                    }
                }
            }
            $data['gallery'] = $gal ? implode(',', $gal) : null;
            if ($p) {
                if ($p['name'] !== $name) $data['slug'] = $this->uniqueSlug('products', $name, (int)$p['id']);
                DB::update('products', $data, 'id=?', [$p['id']]);
                $pid = (int)$p['id'];
            } else {
                $data['slug'] = $this->uniqueSlug('products', $name);
                $data['created_at'] = now();
                $pid = DB::insert('products', $data);
            }
            log_activity('admin.product.save', '#' . $pid);
            flash('ok', 'محصول ذخیره شد.');
            redirect(url('admin/products/' . $pid));
        }
        $this->view('product', [
            'pageTitle' => $p ? $p['name'] : 'محصول جدید', 'p' => $p,
            'cats' => DB::all('SELECT id, name FROM product_categories ORDER BY sort'),
            'topActions' => $p ? '<a class="btn btn--sm btn--ghost" href="' . url('shop/' . $p['slug']) . '" target="_blank" rel="noopener">مشاهده در فروشگاه</a>' : '',
        ], 'products');
    }

    // ---------------- orders ----------------
    public function orders(): void
    {
        $this->guard('orders');
        $st = (string)input('status', '');
        $q = trim(en_digits((string)input('q', '')));
        $where = ['1=1'];
        $p = [];
        if ($st === 'open') $where[] = "o.status IN ('paid','processing','ready_pickup')";
        elseif ($st !== '') { $where[] = 'o.status=?'; $p[] = $st; }
        if ($q !== '') { $where[] = '(o.code LIKE ? OR u.mobile LIKE ? OR u.name LIKE ? OR o.recipient_name LIKE ?)'; $l = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%'; array_push($p, $l, $l, $l, $l); }
        $w = implode(' AND ', $where);
        $pg = paginate("SELECT COUNT(*) FROM orders o JOIN users u ON u.id=o.user_id WHERE $w", $p, 30);
        $rows = DB::all("SELECT o.*, u.name uname, u.mobile umobile, (SELECT SUM(qty) FROM order_items WHERE order_id=o.id) qty FROM orders o JOIN users u ON u.id=o.user_id WHERE $w ORDER BY o.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
        $this->view('orders', ['pageTitle' => 'سفارش‌ها', 'rows' => $rows, 'pg' => $pg, 'st' => $st, 'q' => $q], 'orders');
    }

    public function order(string $id): void
    {
        $this->guard('orders');
        $o = DB::find('orders', (int)$id) ?: abort(404);
        $u = DB::find('users', (int)$o['user_id']);
        if (is_post()) {
            $act = (string)input('act');
            if ($act === 'status') {
                $new = (string)input('status');
                if (!in_array($new, self::ORDER_FLOW, true) || !$o['paid_at']) {
                    flash('error', 'این تغییر وضعیت مجاز نیست.');
                } else {
                    $tracking = mb_substr(trim(en_digits((string)input('tracking', ''))), 0, 60);
                    DB::update('orders', ['status' => $new, 'tracking_code' => $tracking ?: $o['tracking_code'], 'updated_at' => now()], 'id=?', [$o['id']]);
                    if ($new !== $o['status'] && !empty($_POST['notify'])) {
                        if ($new === 'shipped') Sms::template($o['recipient_mobile'] ?: $u['mobile'], 'order_shipped', ['code' => $o['code'], 'tracking' => $tracking ?: ($o['tracking_code'] ?: '—')]);
                        if ($new === 'ready_pickup') Sms::template($u['mobile'], 'order_ready', ['code' => $o['code']]);
                    }
                    log_activity('admin.order.status', $o['code'] . ' ' . $new);
                    flash('ok', 'وضعیت سفارش به‌روز شد.');
                }
            } elseif ($act === 'note') {
                DB::update('orders', ['admin_note' => mb_substr(trim((string)input('admin_note', '')), 0, 500) ?: null, 'updated_at' => now()], 'id=?', [$o['id']]);
                flash('ok', 'یادداشت ذخیره شد.');
            } elseif ($act === 'cancel') {
                Orders::cancel($o, trim((string)input('reason', '')), input('refund', '1') !== '0');
                log_activity('admin.order.cancel', $o['code']);
                flash('ok', $o['paid_at'] ? 'سفارش لغو و مبلغ به کیف پول مشتری برگشت.' : 'سفارش لغو شد.');
            } elseif ($act === 'markpaid' && $o['status'] === 'awaiting_payment' && $this->me['role'] === 'admin') {
                // Manual confirmation (e.g. card-to-card) — admin only, logged.
                Orders::markPaid($o);
                log_activity('admin.order.markpaid', $o['code']);
                flash('ok', 'سفارش به‌صورت دستی پرداخت‌شده ثبت شد.');
            }
            redirect(url('admin/orders/' . $o['id']));
        }
        $this->view('order', [
            'pageTitle' => 'سفارش ' . $o['code'], 'o' => $o, 'u' => $u, 'items' => Orders::items((int)$o['id']),
            'payments' => DB::all("SELECT * FROM payments WHERE purpose='order' AND ref_id=? ORDER BY id DESC", [$o['id']]),
            'staffName' => $o['staff_id'] ? DB::val('SELECT name FROM staff WHERE id=?', [$o['staff_id']]) : null,
            'flow' => self::ORDER_FLOW,
        ], 'orders');
    }

    // ---------------- coupons ----------------
    public function coupons(): void
    {
        $this->guard('coupons');
        if (is_post()) {
            $act = (string)input('act');
            $id = input_int('id');
            if ($act === 'toggle') DB::run('UPDATE coupons SET active=1-active WHERE id=?', [$id]);
            elseif ($act === 'delete') {
                if (DB::val('SELECT COUNT(*) FROM coupon_uses WHERE coupon_id=?', [$id])) { DB::update('coupons', ['active' => 0], 'id=?', [$id]); flash('warn', 'کد استفاده شده؛ غیرفعال شد.'); }
                else DB::run('DELETE FROM coupons WHERE id=?', [$id]);
            } else {
                $code = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', en_digits((string)input('code', ''))));
                $type = input('type') === 'fixed' ? 'fixed' : 'percent';
                $value = $type === 'fixed' ? $this->amount('value') : max(1, min(100, input_int('value')));
                if (strlen($code) < 3 || $value <= 0) { flash('error', 'کد (حداقل ۳ حرف لاتین/عدد) و مقدار را وارد کنید.'); redirect(url('admin/coupons')); }
                if (DB::val('SELECT COUNT(*) FROM coupons WHERE code=?', [$code])) { flash('error', 'این کد قبلا ساخته شده.'); redirect(url('admin/coupons')); }
                $scope = (string)input('scope', 'all');
                DB::insert('coupons', [
                    'code' => $code, 'title' => mb_substr(trim((string)input('title', '')), 0, 150) ?: null,
                    'type' => $type, 'value' => $value,
                    'max_discount' => $this->amount('max_discount') ?: null,
                    'min_amount' => $this->amount('min_amount'),
                    'scope' => in_array($scope, ['all', 'booking', 'shop'], true) ? $scope : 'all',
                    'usage_limit' => input_int('usage_limit') ?: null,
                    'per_user_limit' => input_int('per_user_limit') ?: null,
                    'starts_at' => $this->dt('starts', '00:00:00'), 'ends_at' => $this->dt('ends', '23:59:59'),
                    'active' => 1, 'created_at' => now(),
                ]);
                flash('ok', 'کد تخفیف ساخته شد.');
            }
            log_activity('admin.coupon.' . ($act ?: 'add'), '#' . $id);
            redirect(url('admin/coupons'));
        }
        $pg = paginate('SELECT COUNT(*) FROM coupons WHERE user_id IS NULL', [], 40);
        $this->view('coupons', ['pageTitle' => 'کدهای تخفیف', 'pg' => $pg,
            'rows' => DB::all("SELECT * FROM coupons WHERE user_id IS NULL ORDER BY active DESC, id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}"),
            'personal' => (int)DB::val('SELECT COUNT(*) FROM coupons WHERE user_id IS NOT NULL AND active=1 AND (ends_at IS NULL OR ends_at>NOW())'),
        ], 'coupons');
    }

    // ---------------- gift cards ----------------
    public function giftcards(): void
    {
        $this->guard('giftcards');
        if (is_post()) {
            $act = (string)input('act');
            if ($act === 'void') {
                DB::run("UPDATE gift_cards SET status='void' WHERE id=? AND status IN ('active','awaiting_payment')", [input_int('id')]);
                flash('ok', 'کارت باطل شد.');
            } elseif ($act === 'issue') {
                // In-salon sale (paid at the counter): issue an active card directly.
                $amount = $this->amount('amount');
                $mobile = normalize_mobile((string)input('recipient_mobile', ''));
                if ($amount < 10000) { flash('error', 'مبلغ کارت را وارد کنید.'); redirect(url('admin/giftcards')); }
                $id = DB::insert('gift_cards', [
                    'code' => Extras::newGiftCode(), 'amount' => $amount, 'balance' => $amount,
                    'sender_name' => mb_substr(trim((string)input('sender_name', '')), 0, 100) ?: null,
                    'recipient_name' => mb_substr(trim((string)input('recipient_name', '')), 0, 100) ?: null,
                    'recipient_mobile' => $mobile ?: null,
                    'message' => mb_substr(trim((string)input('message', '')), 0, 300) ?: null,
                    'status' => 'awaiting_payment', 'created_at' => now(),
                ]);
                Extras::activateGiftCard($id);
                log_activity('admin.giftcard.issue', '#' . $id . ' ' . $amount);
                flash('ok', 'کارت هدیه صادر شد' . ($mobile ? ' و برای گیرنده پیامک شد.' : '.'));
            }
            redirect(url('admin/giftcards'));
        }
        $pg = paginate("SELECT COUNT(*) FROM gift_cards", [], 30);
        $this->view('giftcards', ['pageTitle' => 'کارت‌های هدیه', 'pg' => $pg,
            'rows' => DB::all("SELECT g.*, b.mobile bmobile, r.mobile rmobile FROM gift_cards g LEFT JOIN users b ON b.id=g.buyer_id LEFT JOIN users r ON r.id=g.redeemed_by ORDER BY g.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}"),
            'sum' => DB::one("SELECT COALESCE(SUM(amount),0) sold, COALESCE(SUM(CASE WHEN status='active' THEN balance END),0) open FROM gift_cards WHERE status IN ('active','used')"),
        ], 'giftcards');
    }

    // ---------------- memberships ----------------
    public function memberships(): void
    {
        $this->guard('memberships');
        $services = DB::all('SELECT id, name FROM services WHERE active=1 ORDER BY sort');
        if (is_post()) {
            $act = (string)input('act');
            $id = input_int('id');
            if ($act === 'toggle') DB::run('UPDATE membership_plans SET active=1-active WHERE id=?', [$id]);
            elseif ($act === 'cancel_m') {
                DB::run("UPDATE memberships SET status='cancelled' WHERE id=? AND status='active'", [$id]);
                flash('ok', 'اشتراک لغو شد.');
            } elseif ($act === 'save') {
                $name = mb_substr(trim((string)input('name', '')), 0, 120);
                $price = $this->amount('price');
                if ($name === '' || $price <= 0) { flash('error', 'نام و قیمت طرح را وارد کنید.'); redirect(url('admin/memberships')); }
                $perks = [];
                foreach ($services as $s) {
                    $c = (int)en_digits((string)($_POST['perk'][$s['id']] ?? '0'));
                    if ($c > 0) $perks[] = ['service_id' => (int)$s['id'], 'count' => min(60, $c)];
                }
                $data = ['name' => $name, 'description' => mb_substr(trim((string)input('description', '')), 0, 1000) ?: null, 'price' => $price,
                    'duration_days' => max(7, min(366, input_int('duration_days', 30))), 'perks' => json_encode($perks),
                    'shop_discount_pct' => max(0, min(50, input_int('shop_discount_pct'))), 'sort' => input_int('sort')];
                if ($id) DB::update('membership_plans', $data, 'id=?', [$id]);
                else DB::insert('membership_plans', $data + ['active' => 1, 'created_at' => now()]);
                flash('ok', 'طرح اشتراک ذخیره شد.');
            }
            log_activity('admin.membership.' . $act, '#' . $id);
            redirect(url('admin/memberships'));
        }
        $edit = input_int('edit') ? DB::find('membership_plans', input_int('edit')) : null;
        $this->view('memberships', ['pageTitle' => 'اشتراک‌های ویژه', 'services' => $services, 'edit' => $edit,
            'plans' => DB::all("SELECT p.*, (SELECT COUNT(*) FROM memberships m WHERE m.plan_id=p.id AND m.status='active' AND m.ends_at>NOW()) members FROM membership_plans p ORDER BY p.sort, p.id"),
            'members' => DB::all("SELECT m.*, u.name uname, u.mobile umobile, p.name pname FROM memberships m JOIN users u ON u.id=m.user_id JOIN membership_plans p ON p.id=m.plan_id WHERE m.status='active' AND m.ends_at>NOW() ORDER BY m.ends_at LIMIT 100"),
        ], 'memberships');
    }

    // ---------------- chairs (QR) ----------------
    public function chairs(): void
    {
        $this->guard('shop');
        if (is_post()) {
            $act = (string)input('act');
            $id = input_int('id');
            if ($act === 'delete') DB::run('DELETE FROM chairs WHERE id=?', [$id]);
            elseif ($act === 'regen') DB::update('chairs', ['token' => strtolower(random_code(8))], 'id=?', [$id]);
            else {
                $label = mb_substr(trim((string)input('label', '')), 0, 50);
                if ($label === '') { flash('error', 'نام صندلی را وارد کنید.'); redirect(url('admin/chairs')); }
                $data = ['label' => $label, 'staff_id' => input_int('staff_id') ?: null];
                if ($id) DB::update('chairs', $data, 'id=?', [$id]);
                else DB::insert('chairs', $data + ['token' => strtolower(random_code(8))]);
            }
            log_activity('admin.chairs.' . ($act ?: 'save'), '#' . $id);
            flash('ok', 'ذخیره شد.');
            redirect(url('admin/chairs'));
        }
        $this->view('chairs', ['pageTitle' => 'QR صندلی‌ها',
            'rows' => DB::all('SELECT c.*, s.name sname FROM chairs c LEFT JOIN staff s ON s.id=c.staff_id ORDER BY c.id'),
            'staff' => DB::all('SELECT id, name FROM staff WHERE active=1 ORDER BY sort'),
            'topActions' => '<button class="btn btn--sm btn--ghost" type="button" data-print>' . 'چاپ کارت‌ها</button>',
        ], 'chairs');
    }
}
