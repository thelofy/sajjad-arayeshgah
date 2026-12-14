<header class="page-head wrap">
  <p class="t-label muted"><?= e($chair['label']) ?><?= $staff ? '، ' . e($staff['name']) : '' ?></p>
  <h1 style="font-size:var(--t-h2)">محصولی که روی موهایت زدیم را می‌خواهی؟</h1>
  <p><?= $today ? 'با یک دکمه به فاکتور امروزت اضافه می‌شود و موقع رفتن تحویل می‌گیری.' : (auth() ? 'امروز نوبتی برایت ثبت نشده؛ محصول به سبد خرید اضافه می‌شود.' : 'برای اضافه کردن به فاکتور امروز اول وارد شو.') ?></p>
</header>
<section class="section section--tight" style="padding-top:0">
  <div class="wrap">
    <?php if (!auth()): ?><p class="mb"><a class="btn" href="<?= url('login') ?>">ورود با شماره موبایل</a></p><?php endif; ?>
    <div class="cards cards--3 mt-5">
      <?php foreach ($products as $p): ?>
        <article class="card">
          <figure class="card__media"><img src="<?= e(upload_url($p['image'], asset('img/tools.jpg'))) ?>" alt="<?= e($p['name']) ?>" width="600" height="600" loading="lazy"></figure>
          <div class="card__body">
            <p class="card__title"><?= e($p['name']) ?></p>
            <div class="card__foot">
              <?= Orders::priceHtml($p) ?>
              <?php if (auth()): ?>
              <form method="post" action="<?= url('c/' . $token) ?>"><?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>"><button class="btn btn--sm"><?= $today ? 'به فاکتور امروز' : 'به سبد' ?></button></form>
              <?php endif; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
