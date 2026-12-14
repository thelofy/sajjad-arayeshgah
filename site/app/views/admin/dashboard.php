<?php
$drinks = ['espresso' => 'اسپرسو', 'tea' => 'چای', 'water' => 'آب', 'none' => 'بدون نوشیدنی'];
$max = 1; foreach ($week as $d) $max = max($max, (int)$d['c']);
?>
<?php
// Owner-only health check: settings that are fine on a laptop but dangerous on the live site.
if ((auth()['role'] ?? '') === 'admin') {
    $health = [];
    if (config('app.debug') === true) $health[] = 'حالت توسعه (debug) روشن است؛ روی سایت واقعی باید در app/config.php خاموش باشد.';
    $zs = (new Zarinpal())->state();
    if ($zs === 'sandbox' || $zs === 'mock') $health[] = 'درگاه در حالت آزمایشی است و پول واقعی دریافت نمی‌کند.';
    elseif ($zs === 'blocked' || $zs === 'missing') $health[] = 'درگاه زرین‌پال تنظیم نشده؛ پرداخت آنلاین و بیعانه کار نمی‌کند. (تنظیمات › پرداخت)';
    if (Settings::get('sms_driver', 'log') === 'log') $health[] = 'پنل پیامک وصل نیست؛ کد ورود و یادآورها فقط در گزارش ذخیره می‌شوند. (پیامک)';
    if (is_dir(BASE_PATH . '/install')) $health[] = 'پوشه install هنوز روی هاست است؛ بعد از نصب آن را پاک کنید.';
    if ($health): ?>
  <div class="alert alert--error" style="margin-bottom:16px"><strong>پیش از استفاده واقعی:</strong><ul style="margin:6px 0 0;padding-inline-start:18px"><?php foreach ($health as $h): ?><li><?= e($h) ?></li><?php endforeach; ?></ul></div>
<?php endif; } ?>
<?php if (!$cronLast || strtotime($cronLast) < time() - 3600 * 3): ?>
  <div class="alert alert--warn" style="margin-bottom:16px">یادآورها و کارهای زمان‌بندی‌شده <?= $cronLast ? 'از ' . e(jdate($cronLast, 'j F H:i')) . ' اجرا نشده‌اند' : 'هنوز اجرا نشده‌اند' ?>. Cron Job را در هاست تنظیم کنید (راهنمای نصب). <?php if (Auth::can('settings')): ?><form method="post" action="<?= url('admin/cron') ?>" class="inline"><?= csrf_field() ?><button class="btn btn--xs btn--ghost">اجرای دستی</button></form><?php endif; ?></div>
<?php endif; ?>

<div class="kpis">
  <div class="kpi"><small>نوبت‌های امروز</small><strong><?= fa_digits($k['today']) ?></strong> <em><?= fa_digits($k['done']) ?> انجام شده</em></div>
  <div class="kpi"><small>درآمد امروز (نوبت)</small><strong><?= money($k['rev_today'], false) ?></strong> <em>تومان</em></div>
  <div class="kpi"><small>درآمد این ماه</small><strong><?= money($k['rev_month'], false) ?></strong><?php if (!$mine): ?> <em>+ <?= money($k['shop_month'], false) ?> فروشگاه</em><?php endif; ?></div>
  <div class="kpi"><small><?= $mine ? 'نوبت‌های ۷ روز آینده' : 'مشتری جدید این ماه' ?></small><strong><?= fa_digits($mine ? $k['upcoming_week'] : $k['new_customers']) ?></strong><?php if (!$mine): ?> <em><?= fa_digits($k['upcoming_week']) ?> نوبت در ۷ روز آینده</em><?php endif; ?></div>
</div>

<div class="cols">
  <section class="box c-8">
    <div class="box__head"><h2>نوبت‌های امروز</h2><a class="link" href="<?= url('admin/calendar') ?>">تقویم</a></div>
    <?php if (!$rows): ?>
      <p class="empty">امروز نوبتی ثبت نشده.</p>
    <?php else: ?>
      <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>ساعت</th><th>مشتری</th><th>خدمات</th><?php if (!$mine): ?><th>آرایشگر</th><?php endif; ?><th>ترجیح</th><th>وضعیت</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $b): $past = strtotime($b['start_at']) < time(); ?>
          <tr>
            <td class="tnum"><a href="<?= url('admin/bookings/' . $b['id']) ?>"><?= fa_digits(date('H:i', strtotime($b['start_at']))) ?></a></td>
            <td><?= e($b['guest_name'] ?: ($b['uname'] ?: mask_mobile((string)$b['umobile']))) ?><?php if (!$b['guest_name'] && (int)$b['visits_count'] === 0): ?> <span class="badge badge--accent">بار اول</span><?php endif; ?></td>
            <td class="wrap-ok"><?= e((string)$b['services']) ?></td>
            <?php if (!$mine): ?><td><?= e($b['sname']) ?></td><?php endif; ?>
            <td class="hint-s"><?= e(join_parts([$drinks[$b['pref_drink'] ?? ''] ?? '', $b['pref_mode'] === 'quiet' ? 'سکوت' : ($b['pref_mode'] === 'chat' ? 'گپ' : '')], '، ')) ?></td>
            <td><span class="badge badge--<?= status_tone($b['status']) ?>"><?= e(status_label($b['status'])) ?></span><?php if ($past && in_array($b['status'], ['confirmed', 'pending'], true)): ?> <a class="btn btn--xs btn--ghost" href="<?= url('admin/bookings/' . $b['id']) ?>#complete">تسویه</a><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  </section>

  <div class="c-4">
    <section class="box">
      <div class="box__head"><h2>دو هفته اخیر</h2></div>
      <div class="bar-chart" role="img" aria-label="تعداد نوبت در روزهای اخیر">
        <?php for ($i = 13; $i >= 0; $i--): $d = date('Y-m-d', strtotime("-$i days")); $c = (int)($week[$d]['c'] ?? 0); ?>
          <span style="height:<?= max(2, (int)round($c * 100 / $max)) ?>%" data-tip="<?= e(Jalali::format($d, 'j F')) ?>: <?= fa_digits($c) ?> نوبت"></span>
        <?php endfor; ?>
      </div>
    </section>
    <?php if ($orders || $lowStock || $reviews || $waiting): ?>
    <section class="box">
      <div class="box__head"><h2>کارهای مانده</h2></div>
      <ul class="list" style="border:0">
        <?php foreach ($orders as $o): ?><li style="padding-block:8px"><a href="<?= url('admin/orders/' . $o['id']) ?>">سفارش <span class="ltr"><?= e($o['code']) ?></span>، <?= e($o['uname'] ?: '') ?></a><span class="badge badge--wait"><?= e(status_label($o['status'])) ?></span></li><?php endforeach; ?>
        <?php foreach ($lowStock as $p): ?><li style="padding-block:8px"><a href="<?= url('admin/products/' . $p['id']) ?>"><?= e($p['name']) ?></a><span class="badge badge--bad">موجودی <?= fa_digits((int)$p['stock']) ?></span></li><?php endforeach; ?>
        <?php if ($reviews): ?><li style="padding-block:8px"><a href="<?= url('admin/reviews') ?>"><?= fa_digits($reviews) ?> نظر منتظر تایید</a></li><?php endif; ?>
        <?php if ($waiting): ?><li style="padding-block:8px"><a href="<?= url('admin/waitlist') ?>"><?= fa_digits($waiting) ?> نفر در لیست انتظار</a></li><?php endif; ?>
      </ul>
    </section>
    <?php endif; ?>
  </div>
</div>
