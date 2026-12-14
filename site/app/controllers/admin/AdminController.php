<?php
declare(strict_types=1);

final class AdminController extends AdminBase
{
    public function dashboard(): void
    {
        $this->guard('dashboard');
        $mine = $this->myStaffId();
        $today = date('Y-m-d');
        $sf = $mine ? ' AND b.staff_id=' . (int)$mine : '';
        $todayRows = DB::all("SELECT b.*, u.name uname, u.mobile umobile, u.pref_drink, u.pref_mode, u.visits_count, s.name sname,
            (SELECT GROUP_CONCAT(name SEPARATOR '، ') FROM booking_items WHERE booking_id=b.id) services
            FROM bookings b LEFT JOIN users u ON u.id=b.user_id JOIN staff s ON s.id=b.staff_id
            WHERE b.start_at BETWEEN ? AND ? AND b.status NOT IN ('cancelled','expired')$sf ORDER BY b.start_at", [$today . ' 00:00:00', $today . ' 23:59:59']);
        $k = [
            'today' => count(array_filter($todayRows, fn($b) => in_array($b['status'], ['confirmed', 'pending', 'completed', 'awaiting_payment'], true))),
            'done' => count(array_filter($todayRows, fn($b) => $b['status'] === 'completed')),
            'rev_today' => (int)DB::val("SELECT COALESCE(SUM(total),0) FROM bookings b WHERE status='completed' AND DATE(start_at)=?$sf", [$today]),
            'rev_month' => (int)DB::val("SELECT COALESCE(SUM(total),0) FROM bookings b WHERE status='completed' AND start_at>=?$sf", [date('Y-m-01')]),
            'shop_month' => $mine ? 0 : (int)DB::val("SELECT COALESCE(SUM(total),0) FROM orders WHERE paid_at>=? AND status NOT IN ('cancelled','refunded')", [date('Y-m-01')]),
            'new_customers' => $mine ? 0 : (int)DB::val("SELECT COUNT(*) FROM users WHERE role='customer' AND created_at>=?", [date('Y-m-01')]),
            'upcoming_week' => (int)DB::val("SELECT COUNT(*) FROM bookings b WHERE start_at BETWEEN ? AND ? AND status IN ('confirmed','pending')$sf", [now(), date('Y-m-d H:i:s', strtotime('+7 days'))]),
        ];
        $orders = !$mine && Auth::can('orders') ? DB::all("SELECT o.*, u.name uname FROM orders o JOIN users u ON u.id=o.user_id WHERE o.status IN ('paid','processing') ORDER BY o.id LIMIT 6") : [];
        $lowStock = !$mine && Auth::can('shop') ? DB::all('SELECT id, name, stock FROM products WHERE active=1 AND stock<=? ORDER BY stock LIMIT 6', [Settings::int('low_stock_threshold', 3)]) : [];
        $reviews = !$mine && Auth::can('reviews') ? (int)DB::val("SELECT COUNT(*) FROM reviews WHERE status='pending'") : 0;
        $waiting = (int)DB::val("SELECT COUNT(*) FROM waitlist WHERE status='waiting' AND day>=?", [$today]);
        $cronLast = Cron::lastRun();
        $week = DB::all("SELECT DATE(start_at) d, COUNT(*) c, COALESCE(SUM(CASE WHEN status='completed' THEN total ELSE 0 END),0) r FROM bookings b WHERE start_at>=? AND start_at<? AND status NOT IN ('cancelled','expired')$sf GROUP BY DATE(start_at)", [date('Y-m-d', strtotime('-13 days')), date('Y-m-d', strtotime('+1 day'))]);
        $this->view('dashboard', [
            'pageTitle' => 'داشبورد', 'rows' => $todayRows, 'k' => $k, 'orders' => $orders, 'lowStock' => $lowStock, 'reviews' => $reviews,
            'waiting' => $waiting, 'cronLast' => $cronLast, 'week' => array_column($week, null, 'd'), 'mine' => $mine,
            'topActions' => Auth::can('bookings') ? '<a class="btn btn--sm" href="' . url('admin/bookings/new') . '">' . icon('plus') . ' نوبت حضوری</a>' : '',
        ], 'dashboard');
    }
}
