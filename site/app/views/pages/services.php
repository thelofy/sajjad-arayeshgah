<header class="page-head wrap">
  <h1>خدمات و قیمت‌ها</h1>
  <p>قیمت‌ها به تومان است. مدت هر خدمت دقیق حساب شده تا نوبت بعدی منتظر نماند.</p>
</header>
<section class="section section--tight" style="padding-top:0">
  <div class="wrap">
    <div class="offer-grid">
      <div class="offer-groups" style="grid-column:span 12;grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr))">
        <?php foreach ($cats as $c): ?>
          <div>
            <h2 class="t-label" style="font-size:15px"><?= e($c['name']) ?></h2>
            <ul class="rows">
              <?php foreach ($c['services'] as $s): ?>
                <li>
                  <span class="rows__name"><?= e($s['name']) ?><small><?= minutes_label((int)$s['duration_min']) ?><?= $s['description'] ? '، ' . e(str_limit($s['description'], 90)) : '' ?></small></span>
                  <span class="rows__value" style="display:flex;gap:12px;align-items:baseline"><?= $s['price_from'] ? 'از ' : '' ?><?= money($s['price'], false) ?>
                    <a class="link" href="<?= url('book', ['service' => $s['id']]) ?>" aria-label="رزرو <?= e($s['name']) ?>">رزرو</a></span>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php if (Settings::bool('deposit_enabled')): ?>
      <p class="alert mt-6">برای ثبت بعضی نوبت‌ها بیعانه گرفته می‌شود و از مبلغ نهایی کم می‌شود. مشتری‌های همیشگی بیعانه نمی‌دهند.</p>
    <?php endif; ?>
    <div class="btn-row mt-6"><a class="btn btn--lg" href="<?= url('book') ?>">رزرو نوبت<?= arr() ?></a></div>
  </div>
</section>
