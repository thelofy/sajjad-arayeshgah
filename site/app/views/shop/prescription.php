<header class="page-head wrap">
  <p class="t-label muted">نسخه مراقبتی</p>
  <h1 style="font-size:var(--t-h2)"><?= e($staff['name'] ?? 'آرایشگرت') ?> این‌ها را برایت پیشنهاد کرده</h1>
  <p>همان محصولاتی که امروز روی موهایت استفاده شد.<?php if ($coupon && $coupon['ends_at'] > now()): ?> کد <strong class="ltr"><?= e($coupon['code']) ?></strong> با <?= fa_digits((int)$coupon['value']) ?>٪ تخفیف تا <?= e(Jalali::format($coupon['ends_at'], 'l j F')) ?> روی سبدت فعال است.<?php endif; ?></p>
</header>
<section class="section section--tight" style="padding-top:0">
  <div class="wrap">
    <?php if (!$products): ?>
      <p class="empty">محصولات این نسخه دیگر موجود نیستند.</p>
    <?php else: ?>
      <div class="cards cards--3"><?php foreach ($products as $p): ?><?= View::partial('partials/product-card', ['p' => $p]) ?><?php endforeach; ?></div>
      <div class="btn-row mt-6"><a class="btn btn--lg" href="<?= url('cart') ?>">رفتن به سبد خرید</a></div>
    <?php endif; ?>
  </div>
</section>
