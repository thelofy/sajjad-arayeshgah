<?php
$start = strtotime($b['start_at']);
$waiting = $b['status'] === 'awaiting_payment';
$due = 0;
foreach ($group as $g) $due += max(0, (int)$g['deposit_amount'] - (int)$g['paid_amount']);
?>
<div class="wrap" style="max-width:820px">
  <header class="page-head" style="padding-bottom:var(--s-5)">
    <p class="badge badge--<?= status_tone($b['status']) ?>"><?= e(status_label($b['status'])) ?></p>
    <h1 class="mt-3" style="font-size:var(--t-h2)"><?= $waiting ? 'نوبت برایت نگه داشته شد' : ($b['status'] === 'pending' ? 'نوبت ثبت شد و منتظر تایید سالن است' : 'نوبتت قطعی شد') ?></h1>
    <?php if ($waiting): ?>
      <p>برای قطعی شدن، بیعانه را تا ساعت <?= fa_digits(date('H:i', strtotime((string)$b['hold_expires_at']))) ?> پرداخت کن؛ بعد از آن نوبت آزاد می‌شود.</p>
    <?php else: ?>
      <p>جزئیات نوبت پیامک شد. یک روز و دو ساعت قبل هم یادآوری می‌فرستیم.</p>
    <?php endif; ?>
  </header>

  <div class="panel">
    <dl class="kv">
      <dt>زمان</dt><dd><strong><?= e(Jalali::format($b['start_at'], 'l j F')) ?>، ساعت <?= fa_digits(date('H:i', $start)) ?></strong></dd>
      <dt>آرایشگر</dt><dd><?= e($staff['name'] ?? '') ?><?= !empty($staff['chair_no']) ? '، صندلی ' . fa_digits((string)$staff['chair_no']) : '' ?></dd>
      <dt>خدمات</dt><dd><?= e(implode('، ', array_column($items, 'name'))) ?></dd>
      <?php if (count($group) > 1): ?><dt>همراهان</dt><dd><?= e(implode('، ', array_filter(array_column($group, 'guest_name')))) ?></dd><?php endif; ?>
      <dt>کد نوبت</dt><dd class="ltr tnum" style="text-align:end"><?= e($b['code']) ?></dd>
      <dt>مبلغ</dt><dd><?= money(array_sum(array_column($group, 'total'))) ?><?php if ((int)$b['paid_amount'] > 0): ?> <span class="muted">(<?= money(array_sum(array_column($group, 'paid_amount'))) ?> پرداخت شده)</span><?php endif; ?></dd>
    </dl>
  </div>

  <?php if ($pickup): ?>
  <div class="panel">
    <p class="opt__title">محصولات کنار گذاشته شده برای تحویل در سالن</p>
    <ul class="rows">
      <?php foreach ($pickupItems as $it): ?><li><span><?= e($it['name']) ?> × <?= fa_digits((int)$it['qty']) ?></span><span class="rows__value"><?= money((int)$it['price'] * (int)$it['qty']) ?></span></li><?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>

  <div class="btn-row mt-6">
    <?php if ($waiting && $due > 0): ?>
      <form method="post" action="<?= url('pay/booking/' . $b['code']) ?>"><?= csrf_field() ?><button class="btn btn--lg">پرداخت <?= money($due) ?> بیعانه</button></form>
    <?php else: ?>
      <a class="btn btn--lg" href="<?= url('booking/' . $b['code'] . '/ics') ?>"><?= icon('calendar') ?> افزودن به تقویم</a>
    <?php endif; ?>
    <a class="btn btn--ghost btn--lg" href="<?= url('account/bookings/' . $b['code']) ?>">مدیریت نوبت</a>
    <?php if ($mu = setting('map_url')): ?><a class="btn btn--ghost btn--lg" href="<?= e($mu) ?>" target="_blank" rel="noopener">مسیریابی</a><?php endif; ?>
  </div>
  <p class="muted mt-5" style="font-size:15px;padding-bottom:var(--s-9)">لغو یا جابه‌جایی تا <?= fa_digits(Settings::int('cancel_window_hours', 3)) ?> ساعت قبل از نوبت از بخش «نوبت‌های من» ممکن است.</p>
</div>
