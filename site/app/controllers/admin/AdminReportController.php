<?php
declare(strict_types=1);

/** Revenue reports, barber commissions, payments and activity/SMS logs. */
final class AdminReportController extends AdminBase
{
    /** [from, to] as Y-m-d from Jalali inputs (defaults: this Jalali month so far). */
    private function range(): array
    {
        $from = Jalali::parse((string)input('from', ''));
        $to = Jalali::parse((string)input('to', ''));
        if (!$from) {
            [$jy, $jm] = Jalali::fromGregorian((int)date('Y'), (int)date('n'), (int)date('j'));
            [$gy, $gm, $gd] = Jalali::toGregorian($jy, $jm, 1);
            $from = sprintf('%04d-%02d-%02d', $gy, $gm, $gd);
        }
        if (!$to || $to < $from) $to = date('Y-m-d');
        if ((strtotime($to) - strtotime($from)) > 400 * 86400) $from = date('Y-m-d', strtotime($to . ' -400 days'));
        return [$from, $to];
    }

    public function index(): void
    {
        $this->guard('reports');
        [$from, $to] = $this->range();
        $a = [$from . ' 00:00:00', $to . ' 23:59:59'];
        $svc = DB::one("SELECT COUNT(*) n, COALESCE(SUM(total),0) rev, COALESCE(SUM(discount+offpeak_discount),0) disc FROM bookings WHERE status='completed' AND start_at BETWEEN ? AND ?", $a);
        $shop = DB::one("SELECT COUNT(*) n, COALESCE(SUM(total+wallet_used+credit_used+giftcard_used-shipping),0) rev FROM orders WHERE paid_at BETWEEN ? AND ? AND status NOT IN ('cancelled','refunded')", $a);
        $cancel = DB::one("SELECT SUM(status='cancelled') c, SUM(status='no_show') ns, COUNT(*) n FROM bookings WHERE start_at BETWEEN ? AND ? AND status IN ('completed','cancelled','no_show')", $a);
        $daily = [];
        foreach (DB::all("SELECT DATE(start_at) d, SUM(total) t FROM bookings WHERE status='completed' AND start_at BETWEEN ? AND ? GROUP BY DATE(start_at)", $a) as $r) $daily[$r['d']]['s'] = (int)$r['t'];
        foreach (DB::all("SELECT DATE(paid_at) d, SUM(total+wallet_used+credit_used+giftcard_used-shipping) t FROM orders WHERE paid_at BETWEEN ? AND ? AND status NOT IN ('cancelled','refunded') GROUP BY DATE(paid_at)", $a) as $r) $daily[$r['d']]['p'] = (int)$r['t'];
        $days = [];
        for ($t = strtotime($from); $t <= strtotime($to); $t += 86400) { $d = date('Y-m-d', $t); $days[$d] = ['s' => $daily[$d]['s'] ?? 0, 'p' => $daily[$d]['p'] ?? 0]; }
        $this->view('reports', [
            'pageTitle' => 'گزارش‌ها', 'from' => $from, 'to' => $to, 'svc' => $svc, 'shop' => $shop, 'cancel' => $cancel, 'days' => $days,
            'byStaff' => DB::all("SELECT s.name, COUNT(b.id) n, COALESCE(SUM(b.total),0) rev, ROUND(AVG(TIMESTAMPDIFF(MINUTE,b.start_at,b.end_at))) mins FROM staff s LEFT JOIN bookings b ON b.staff_id=s.id AND b.status='completed' AND b.start_at BETWEEN ? AND ? GROUP BY s.id, s.name ORDER BY rev DESC", $a),
            'byService' => DB::all("SELECT bi.name, COUNT(*) n, SUM(bi.price) rev FROM booking_items bi JOIN bookings b ON b.id=bi.booking_id WHERE b.status='completed' AND b.start_at BETWEEN ? AND ? GROUP BY bi.name ORDER BY rev DESC LIMIT 12", $a),
            'byProduct' => DB::all("SELECT oi.name, SUM(oi.qty) n, SUM(oi.qty*oi.price) rev FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.paid_at BETWEEN ? AND ? AND o.status NOT IN ('cancelled','refunded') GROUP BY oi.name ORDER BY rev DESC LIMIT 10", $a),
            'bySource' => DB::all("SELECT source, COUNT(*) n FROM bookings WHERE start_at BETWEEN ? AND ? AND status IN ('completed','confirmed') GROUP BY source", $a),
            'byHour' => DB::all("SELECT HOUR(start_at) h, COUNT(*) n FROM bookings WHERE start_at BETWEEN ? AND ? AND status IN ('completed','confirmed') GROUP BY HOUR(start_at) ORDER BY h", $a),
            'newCustomers' => (int)DB::val("SELECT COUNT(*) FROM users WHERE role='customer' AND created_at BETWEEN ? AND ?", $a),
            'returning' => (int)DB::val("SELECT COUNT(DISTINCT user_id) FROM bookings WHERE status='completed' AND start_at BETWEEN ? AND ? AND user_id IN (SELECT user_id FROM bookings WHERE status='completed' AND start_at < ?)", [$a[0], $a[1], $a[0]]),
            'topActions' => '<a class="btn btn--sm btn--ghost" href="' . url('admin/reports/export', ['from' => Jalali::toInput($from), 'to' => Jalali::toInput($to)]) . '">' . icon('download') . ' خروجی Excel</a>',
        ], 'reports');
    }

    public function export(): void
    {
        $this->guard('reports');
        [$from, $to] = $this->range();
        log_activity('admin.reports.export', "$from..$to");
        $rows = DB::all("SELECT b.code, b.start_at, s.name sname, COALESCE(u.name,b.guest_name) cname, u.mobile, (SELECT GROUP_CONCAT(name SEPARATOR ' + ') FROM booking_items WHERE booking_id=b.id) services, b.subtotal, b.discount+b.offpeak_discount disc, b.total, b.paid_amount, b.status, b.source
            FROM bookings b JOIN staff s ON s.id=b.staff_id LEFT JOIN users u ON u.id=b.user_id WHERE b.start_at BETWEEN ? AND ? ORDER BY b.start_at", [$from . ' 00:00:00', $to . ' 23:59:59']);
        $rows = array_map(function ($r) { $r['start_at'] = Jalali::format($r['start_at'], 'Y/m/d H:i'); $r['status'] = status_label($r['status']); return $r; }, $rows);
        $this->csv('bookings-' . $from . '_' . $to . '.csv', ['کد', 'زمان', 'آرایشگر', 'مشتری', 'موبایل', 'خدمات', 'جمع', 'تخفیف', 'مبلغ نهایی', 'پرداخت آنلاین', 'وضعیت', 'منبع'], $rows);
    }

    public function commissions(): void
    {
        $this->guard('reports');
        if (is_post()) {
            $ids = array_map('intval', (array)($_POST['ids'] ?? []));
            if (input('act') === 'pay_staff') $ids = DB::col("SELECT id FROM commissions WHERE staff_id=? AND status='pending'", [input_int('staff_id')]);
            if ($ids) {
                $in = DB::in($ids);
                DB::run("UPDATE commissions SET status='paid', paid_at=? WHERE status='pending' AND id IN ($in)", array_merge([now()], $ids));
                log_activity('admin.commissions.paid', count($ids) . ' rows');
                flash('ok', fa_digits(count($ids)) . ' ردیف تسویه شد.');
            }
            redirect(url('admin/commissions'));
        }
        $staff = input_int('staff');
        $w = "c.status='pending'" . ($staff ? ' AND c.staff_id=?' : '');
        $this->view('commissions', ['pageTitle' => 'پورسانت آرایشگرها', 'staffId' => $staff,
            'summary' => DB::all("SELECT s.id, s.name, COALESCE(SUM(CASE WHEN c.status='pending' AND c.source='service' THEN c.amount END),0) svc, COALESCE(SUM(CASE WHEN c.status='pending' AND c.source='product' THEN c.amount END),0) prod, COALESCE(SUM(CASE WHEN c.status='paid' AND c.paid_at >= NOW() - INTERVAL 30 DAY THEN c.amount END),0) paid30 FROM staff s LEFT JOIN commissions c ON c.staff_id=s.id GROUP BY s.id, s.name, s.sort ORDER BY s.sort"),
            'rows' => DB::all("SELECT c.*, s.name sname, COALESCE(b.code, o.code) code FROM commissions c JOIN staff s ON s.id=c.staff_id LEFT JOIN bookings b ON c.source='service' AND b.id=c.ref_id LEFT JOIN orders o ON c.source='product' AND o.id=c.ref_id WHERE $w ORDER BY c.id DESC LIMIT 300", $staff ? [$staff] : []),
            'staff' => DB::all('SELECT id, name FROM staff ORDER BY sort'),
        ], 'commissions');
    }

    public function payments(): void
    {
        $this->guard('payments');
        $st = (string)input('status', '');
        $w = in_array($st, ['paid', 'failed', 'init', 'cancelled'], true) ? 'p.status=?' : '1=1';
        $pr = $w === '1=1' ? [] : [$st];
        $pg = paginate("SELECT COUNT(*) FROM payments p WHERE $w", $pr, 40);
        $this->view('payments', ['pageTitle' => 'تراکنش‌های درگاه', 'pg' => $pg, 'st' => $st,
            'rows' => DB::all("SELECT p.*, u.name uname, u.mobile umobile FROM payments p LEFT JOIN users u ON u.id=p.user_id WHERE $w ORDER BY p.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $pr),
            'today' => DB::one("SELECT COUNT(*) n, COALESCE(SUM(amount),0) s FROM payments WHERE status='paid' AND verified_at >= CURDATE()"),
        ], 'payments');
    }

    public function logs(): void
    {
        $this->guard('logs');
        $tab = input('tab') === 'sms' ? 'sms' : 'activity';
        if ($tab === 'sms') {
            $pg = paginate('SELECT COUNT(*) FROM sms_logs', [], 50);
            $rows = DB::all("SELECT * FROM sms_logs ORDER BY id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}");
        } else {
            $pg = paginate('SELECT COUNT(*) FROM activity_logs', [], 50);
            $rows = DB::all("SELECT a.*, u.name uname, u.mobile umobile, u.role FROM activity_logs a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}");
        }
        $this->view('logs', ['pageTitle' => 'گزارش فعالیت', 'tab' => $tab, 'rows' => $rows, 'pg' => $pg], 'logs');
    }
}
