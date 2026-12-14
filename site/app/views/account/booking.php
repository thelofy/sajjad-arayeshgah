<?php include __DIR__ . '/_open.php';
$future = strtotime($b['start_at']) > time();
$due = 0; foreach ($group as $g) $due += max(0, (int)$g['deposit_amount'] - (int)$g['paid_amount']);
// A group is one purchase for the customer: show its totals, not just the first person's.
$sum = fn(string $k) => array_sum(array_map(fn($g) => (int)$g[$k], $group));
$isGroup = count($group) > 1;
?>
<div class="acc__head">
  <div>
    <p class="crumbs"><a href="<?= url('account/bookings') ?>">نوبت‌ها</a> / <span class="ltr"><?= e($b['code']) ?></span></p>
    <h1 style="font-size:var(--t-h2)"><?= e(Jalali::format($b['start_at'], 'l j F')) ?>، ساعت <?= fa_digits(date('H:i', strtotime($b['start_at']))) ?></h1>
  </div>
  <span class="badge badge--<?= status_tone($b['status']) ?>"><?= e(status_label($b['status'])) ?></span>
</div>
<div class="panel">
  <dl class="kv">
    <dt>آرایشگر</dt><dd><?= e($staff['name'] ?? '') ?></dd>
    <dt>خدمات</dt><dd><?= e(implode('، ', array_map(fn($i) => $i['name'] . ' (' . money($i['price'], false) . ')', $items))) ?></dd>
    <?php if (count($group) > 1): ?><dt>گروه</dt><dd><?= fa_digits(count($group)) ?> نفر: <?= e(implode('، ', array_map(fn($g) => $g['guest_name'] ?: 'خودم', $group))) ?></dd><?php endif; ?>
    <?php if ($sum('offpeak_discount') > 0): ?><dt>تخفیف ساعت خلوت</dt><dd>−<?= money($sum('offpeak_discount')) ?></dd><?php endif; ?>
    <?php if ($sum('discount') > 0): ?><dt>تخفیف</dt><dd>−<?= money($sum('discount')) ?></dd><?php endif; ?>
    <dt>مبلغ<?= $isGroup ? ' (' . fa_digits(count($group)) . ' نفر)' : '' ?></dt><dd><strong><?= money($sum('total')) ?></strong></dd>
    <?php if ($sum('paid_amount') > 0): ?><dt>پرداخت شده</dt><dd><?= money($sum('paid_amount')) ?><?php if ($b['status'] === 'cancelled'): $gids = array_map(fn($g) => (int)$g['id'], $group); $back = (int)DB::val("SELECT COALESCE(SUM(amount),0) FROM wallet_tx WHERE ref_type='booking' AND amount>0 AND ref_id IN (" . DB::in($gids) . ")", $gids); ?> <span class="muted" style="font-size:14px">(<?= $back > 0 ? 'به کیف پول برگشت' : 'طبق قوانین لغو، برنگشت' ?>)</span><?php endif; ?></dd><?php endif; ?>
    <?php if ($b['customer_note']): ?><dt>یادداشت</dt><dd><?= e($b['customer_note']) ?></dd><?php endif; ?>
    <?php if ($b['cancel_reason']): ?><dt>دلیل لغو</dt><dd><?= e($b['cancel_reason']) ?></dd><?php endif; ?>
  </dl>
</div>

<div class="btn-row mt-6">
  <?php if ($b['status'] === 'awaiting_payment' && $due > 0 && $b['hold_expires_at'] > now()): ?>
    <form method="post" action="<?= url('pay/booking/' . $b['code']) ?>"><?= csrf_field() ?><button class="btn">پرداخت بیعانه (<?= money($due) ?>)</button></form>
  <?php endif; ?>
  <?php if ($future && in_array($b['status'], ['confirmed', 'pending'], true)): ?>
    <a class="btn btn--ghost" href="<?= url('booking/' . $b['code'] . '/ics') ?>"><?= icon('calendar') ?> افزودن به تقویم</a>
  <?php endif; ?>
  <?php if ($canMove && !$b['group_code']): ?><a class="btn btn--ghost" href="<?= url('account/bookings/' . $b['code'] . '/move') ?>">جابه‌جایی</a><?php endif; ?>
  <?php if ($b['status'] === 'completed'): ?>
    <a class="btn" href="<?= url('book', ['repeat' => 1]) ?>"><?= icon('refresh') ?> همین را دوباره رزرو کن</a>
    <?php if (!$review): ?><a class="btn btn--ghost" href="<?= e($reviewLink) ?>">ثبت نظر</a><?php endif; ?>
  <?php endif; ?>
</div>

<?php if ($canCancel): ?>
  <form method="post" action="<?= url('account/bookings/' . $b['code'] . '/cancel') ?>" class="panel mt-7 stack-3" data-confirm="نوبت لغو شود؟">
    <?= csrf_field() ?>
    <p class="opt__title">لغو نوبت</p>
    <?php if ((int)$b['paid_amount'] > 0): ?><p class="muted" style="font-size:15px"><?= BookingService::refundsOnCancel($b) ? 'مبلغ پرداخت‌شده به کیف پولت برمی‌گردد و برای نوبت یا خرید بعدی قابل استفاده است.' : 'طبق قوانین، بیعانه در لغو برگشت داده نمی‌شود.' ?></p><?php endif; ?>
    <div class="field"><label for="reason">دلیل (اختیاری)</label><input class="input" id="reason" name="reason" maxlength="200"></div>
    <div><button class="btn btn--ghost">لغو نوبت</button></div>
  </form>
<?php elseif ($future && in_array($b['status'], ['confirmed', 'pending'], true)): ?>
  <p class="muted mt-6">مهلت لغو آنلاین گذشته است<?php if ($ph = setting('phone')): ?>؛ برای تغییر تماس بگیر: <a class="link ltr" href="tel:<?= e(en_digits($ph)) ?>"><?= e(fa_digits($ph)) ?></a><?php endif; ?>.</p>
<?php endif; ?>
<?php include __DIR__ . '/_close.php'; ?>
