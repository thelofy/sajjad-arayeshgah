<?php include __DIR__ . '/_open.php'; ?>
<div class="acc__head">
  <div>
    <p class="crumbs"><a href="<?= url('account/bookings/' . $b['code']) ?>">نوبت <span class="ltr"><?= e($b['code']) ?></span></a> / جابه‌جایی</p>
    <h1 style="font-size:var(--t-h2)">زمان جدید با <?= e($staff['name'] ?? '') ?></h1>
    <p class="muted">زمان فعلی: <?= e(Jalali::format($b['start_at'], 'l j F')) ?>، ساعت <?= fa_digits(date('H:i', strtotime($b['start_at']))) ?></p>
  </div>
</div>
<?php if ($minOff): ?><p class="alert alert--warn" style="margin-bottom:var(--s-4)">این نوبت با تخفیف ساعت خلوت (<?= fa_digits($minOff) ?>٪) ثبت شده؛ فقط ساعت‌هایی نمایش داده می‌شوند که همین تخفیف را دارند. برای ساعت دیگر، نوبت را لغو و دوباره رزرو کن.</p><?php endif; ?>
<div data-move data-services="<?= e(implode(',', $serviceIds)) ?>" data-staff="<?= (int)$b['staff_id'] ?>" data-min-off="<?= (int)$minOff ?>">
  <?= csrf_field() ?>
  <div class="days" data-days role="listbox" aria-label="روزها"></div>
  <div class="slots" data-slots aria-live="polite"></div>
  <form method="post" action="<?= url('account/bookings/' . $b['code'] . '/move') ?>" class="wiz__nav" style="align-items:center">
    <?= csrf_field() ?>
    <input type="hidden" name="date"><input type="hidden" name="time">
    <span data-move-label class="muted"></span>
    <button type="submit" class="btn">ثبت زمان جدید</button>
  </form>
</div>
<?php include __DIR__ . '/_close.php'; ?>
