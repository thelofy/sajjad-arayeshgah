<header class="page-head wrap">
  <h1>اشتراک ماهانه</h1>
  <p>اگر مرتب می‌آیی، با اشتراک ماهانه کمتر می‌پردازی. نوبت‌ها مثل همیشه آنلاین رزرو می‌شوند و هزینه از اشتراک کم می‌شود.</p>
</header>
<section class="section section--tight" style="padding-top:0">
  <div class="wrap">
    <?php if (!$plans): ?>
      <p class="empty">فعلا اشتراکی تعریف نشده است.</p>
    <?php else: ?>
      <div class="cards cards--3">
        <?php foreach ($plans as $pl): ?>
          <article class="card">
            <div class="card__body" style="padding:var(--s-5);gap:var(--s-3)">
              <h2 style="font-size:24px"><?= e($pl['name']) ?></h2>
              <p class="product__price"><?= money($pl['price']) ?> <small class="muted" style="font-size:15px;font-weight:400">برای <?= fa_digits((int)$pl['duration_days']) ?> روز</small></p>
              <?php if ($pl['description']): ?><p class="muted"><?= e($pl['description']) ?></p><?php endif; ?>
              <ul class="specs">
                <?php foreach (Extras::planPerksText($pl) as $t): ?><li><span><?= e($t) ?></span><?= icon('check') ?></li><?php endforeach; ?>
              </ul>
              <form method="post" action="<?= url('club/' . $pl['id']) ?>" class="mt-4">
                <?= csrf_field() ?>
                <button class="btn btn--block">خرید اشتراک</button>
              </form>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<section class="section section--alt section--tight">
  <div class="wrap visit-grid" style="align-items:center">
    <div class="stack-4">
      <h2>کارت هدیه</h2>
      <p class="t-lead">برای تولد یا تشکر، اعتبار سالن را هدیه بده. گیرنده پیامک می‌گیرد و هر وقت خواست نوبت می‌گیرد یا خرید می‌کند.</p>
      <div class="btn-row"><a class="btn" href="<?= url('gift') ?>">خرید کارت هدیه<?= arr() ?></a></div>
    </div>
    <figure class="pl-photo" style="aspect-ratio:4/3"><img src="<?= asset('img/interior-chair.jpg') ?>" alt="صندلی آرایشگاه کنار پنجره" width="1600" height="1067" loading="lazy" decoding="async"></figure>
  </div>
</section>
