<?php
declare(strict_types=1);

final class PayController
{
    /** Retry paying a booking deposit. */
    public function booking(string $code): void
    {
        $u = Auth::requireCustomer();
        $b = DB::one('SELECT * FROM bookings WHERE code=? AND user_id=?', [$code, $u['id']]);
        if (!$b) abort(404);
        if ($b['status'] !== 'awaiting_payment' || $b['hold_expires_at'] < now()) {
            flash('error', 'مهلت پرداخت این نوبت تمام شده است. لطفا دوباره نوبت بگیرید.');
            redirect(url('booking/done/' . $code));
        }
        $due = 0;
        foreach (BookingService::groupOf($b) as $g) $due += max(0, (int)$g['deposit_amount'] - (int)$g['paid_amount']);
        if ($due <= 0) { BookingService::confirmGroup($b); redirect(url('booking/done/' . $code)); }
        $r = Payments::start('booking', (int)$b['id'], $due, $u, 'بیعانه نوبت ' . $b['code']);
        if (!$r['ok']) { flash('error', $r['error']); redirect(url('booking/done/' . $code)); }
        redirect($r['url']);
    }

    public function order(string $code): void
    {
        $u = Auth::requireCustomer();
        $o = DB::one('SELECT * FROM orders WHERE code=? AND user_id=?', [$code, $u['id']]);
        if (!$o) abort(404);
        if ($o['status'] !== 'awaiting_payment') redirect(url('account/orders/' . $code));
        $r = Payments::start('order', (int)$o['id'], (int)$o['total'], $u, 'سفارش ' . $o['code']);
        if (!$r['ok']) { flash('error', $r['error']); redirect(url('account/orders/' . $code)); }
        redirect($r['url']);
    }

    /** Fake gateway page for local testing (only when Zarinpal::mock() is on). */
    public function mock(): void
    {
        if (!(new Zarinpal())->mock()) abort(404);
        $pid = input_int('pid');
        $auth = (string)input('Authority', '');
        if (!preg_match('/^MOCK[a-f0-9]{32}$/', $auth)) abort(404);
        $ok = url('payment/callback', ['pid' => $pid, 'Authority' => $auth, 'Status' => 'OK']);
        $no = url('payment/callback', ['pid' => $pid, 'Authority' => $auth, 'Status' => 'NOK']);
        View::render('pages/error', ['pageTitle' => 'درگاه آزمایشی', 'code' => '', 'title' => 'درگاه آزمایشی (فقط محیط توسعه)', 'msg' => 'مبلغ: ' . money(input_int('amount')), 'noindex' => true, 'mockLinks' => [$ok, $no]]);
    }

    public function callback(): void
    {
        $pid = input_int('pid');
        $authority = (string)($_GET['Authority'] ?? $_GET['authority'] ?? '');
        $status = (string)($_GET['Status'] ?? $_GET['status'] ?? '');
        if (!$pid || !preg_match('/^[A-Za-z0-9]{10,64}$/', $authority)) abort(404);
        $r = Payments::callback($pid, $authority, $status);
        View::render('pages/payment-result', ['pageTitle' => $r['ok'] ? 'پرداخت موفق' : 'پرداخت ناموفق', 'r' => $r, 'noindex' => true]);
    }
}
