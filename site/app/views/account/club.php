<?php include __DIR__ . '/_open.php'; ?>
<div class="acc__head"><h1 style="font-size:var(--t-h2)">اشتراک و امتیاز</h1></div>
<?php if ($m): ?>
  <div class="panel">
    <p class="opt__title"><?= e($plan['name'] ?? 'اشتراک') ?>، فعال تا <?= e(Jalali::format($m['ends_at'], 'l j F')) ?></p>
    <?php if ($remaining): ?>
      <ul class="specs mt-3"><?php foreach ($remaining as $r): ?><li><span><?= e($r['name']) ?></span><span><?= fa_digits($r['count']) ?> بار باقی‌مانده</span></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <?php if ((int)$m['shop_discount_pct']): ?><p class="mt-3 muted"><?= fa_digits((int)$m['shop_discount_pct']) ?>٪ تخفیف خودکار روی خرید از فروشگاه.</p><?php endif; ?>
  </div>
<?php else: ?>
  <p class="empty">اشتراک فعالی نداری.</p>
  <?php if ($plans): ?>
    <div class="cards cards--3 mt-5">
      <?php foreach ($plans as $pl): ?>
        <div class="card"><div class="card__body">
          <p class="opt__title"><?= e($pl['name']) ?></p>
          <p class="price"><?= money($pl['price']) ?></p>
          <ul class="muted" style="font-size:14px;list-style:none"><?php foreach (Extras::planPerksText($pl) as $t): ?><li><?= e($t) ?></li><?php endforeach; ?></ul>
          <form method="post" action="<?= url('club/' . $pl['id']) ?>" class="card__foot"><?= csrf_field() ?><button class="btn btn--sm btn--block">خرید</button></form>
        </div></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>
<div class="panel mt-6">
  <p class="opt__title">امتیاز وفاداری: <?= fa_digits((int)$u['points']) ?></p>
  <p class="muted mt-2" style="font-size:15px">با هر نوبت امتیاز می‌گیری<?php if (Settings::bool('cashback_enabled')): ?> و <?= fa_digits(Settings::int('cashback_pct')) ?>٪ مبلغ نوبت به «اعتبار خرید» فروشگاه برمی‌گردد<?php endif; ?>.<?php if ((int)$u['trusted']): ?> چون مشتری همیشگی هستی، بیعانه نمی‌دهی.<?php else: ?> بعد از <?= fa_digits(Settings::int('trusted_after_visits')) ?> مراجعه، دیگر بیعانه لازم نیست.<?php endif; ?></p>
</div>
<?php include __DIR__ . '/_close.php'; ?>
