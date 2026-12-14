<?php
$site = (string)setting('site_name');
$hours = today_hours();
$todayW = iran_weekday(date('Y-m-d'));
$open = $hours[$todayW] ?? null;
$place = trim((string)setting('district')) ?: (string)setting('city');
?>
<!-- deal: place · palette warm-paper-walnut (walnut and leather of the chairs on warm paper) · Estedad/Vazirmatn · nav-split · footer-columns · surface-pairs · solid buttons · leaf mark · offer: pair · moment: photo-chapters · close: name -->
<section class="hero" data-enter aria-labelledby="hero-h">
  <div class="hero__text">
    <?php if ($open): ?><p class="hero__note enter"><span class="dot" aria-hidden="true"></span>امروز <?= fa_digits($open[0]) ?> تا <?= fa_digits($open[1]) ?> باز هستیم</p><?php endif; ?>
    <h1 id="hero-h" class="enter"><?= e(setting('theme_hero_title')) ?></h1>
    <p class="hero__lead enter"><?= e(setting('theme_hero_text')) ?></p>
    <div class="btn-row enter">
      <a class="btn btn--lg" href="<?= url('book') ?>">رزرو نوبت<svg class="arr" viewBox="0 0 12 12" aria-hidden="true"><path d="M11 6H2M5.5 2.5 2 6l3.5 3.5" fill="none" stroke="currentColor" stroke-width="1.5"/></svg></a>
      <a class="btn btn--ghost btn--lg" href="#free-today">امروز کی خالیه؟</a>
    </div>
    <p class="hero__facts enter">
      <?php if ($minPrice): ?><span>اصلاح از <strong><?= money($minPrice) ?></strong></span><?php endif; ?>
      <span><strong><?= fa_digits(count($staff)) ?></strong> آرایشگر</span>
      <span>نوبت آنلاین در <strong>کمتر از یک دقیقه</strong></span>
    </p>
  </div>
  <figure class="hero__media">
    <img src="<?= e(upload_url((string)setting('hero_image'), asset('img/hero.jpg'))) ?>" alt="آرایشگر در حال اصلاح صورت مشتری با تیغ" width="2000" height="1333" fetchpriority="high" decoding="async">
  </figure>
</section>

<section class="section" id="visit" data-place="visit" aria-labelledby="visit-h">
  <div class="wrap">
    <div class="visit-grid">
      <div class="visit">
        <h2 id="visit-h">سر بزنید</h2>
        <div class="visit__cols">
          <div class="stack-4">
            <address><?= e($place) ?><?php if (setting('address')): ?><br><span class="muted"><?= e(setting('address')) ?></span><?php endif; ?></address>
            <?php if ($ph = setting('phone')): ?><p><a class="link ltr" href="tel:<?= e(en_digits($ph)) ?>"><?= e(fa_digits($ph)) ?></a></p><?php endif; ?>
            <?php if ($mu = setting('map_url')): ?><a class="btn btn--ghost" href="<?= e($mu) ?>" target="_blank" rel="noopener">مسیریابی</a><?php endif; ?>
          </div>
          <ul class="hours" aria-label="ساعت کاری">
            <?php for ($w = 0; $w < 7; $w++): ?>
              <li class="<?= $w === $todayW ? 'is-today' : '' ?>"><span><?= weekday_name($w) ?></span><span class="tnum"><?= isset($hours[$w]) ? fa_digits($hours[$w][0] . ' تا ' . $hours[$w][1]) : 'تعطیل' ?></span></li>
            <?php endfor; ?>
          </ul>
        </div>
        <div class="free-today" id="free-today" data-free-today aria-live="polite">
          <p class="t-label">نزدیک‌ترین وقت‌های خالی</p>
          <div class="free-today__list" data-free-list><span class="muted">در حال بررسی…</span></div>
        </div>
      </div>
      <figure class="pl-photo"><img src="<?= asset('img/interior-room.jpg') ?>" alt="سالن با صندلی‌های چرمی و آینه‌ها" width="1600" height="1067" loading="lazy" decoding="async"></figure>
    </div>
  </div>
</section>

<section class="section section--alt" id="services" aria-labelledby="svc-h">
  <div class="wrap">
    <div class="section-head">
      <h2 id="svc-h">خدمات و قیمت‌ها</h2>
      <a class="link" href="<?= url('services') ?>">همه خدمات<svg class="arr" viewBox="0 0 12 12" aria-hidden="true"><path d="M11 6H2M5.5 2.5 2 6l3.5 3.5" fill="none" stroke="currentColor" stroke-width="1.5"/></svg></a>
    </div>
    <div class="offer-grid">
      <div class="offer-groups">
        <?php foreach (array_slice($cats, 0, 4) as $c): ?>
          <div>
            <p class="t-label"><?= e($c['name']) ?></p>
            <ul class="rows">
              <?php foreach (array_slice($c['services'], 0, 4) as $s): ?>
                <li><a class="rows__name" href="<?= url('book', ['service' => $s['id']]) ?>"><?= e($s['name']) ?><small><?= minutes_label((int)$s['duration_min']) ?></small></a><span class="rows__value"><?= $s['price_from'] ? 'از ' : '' ?><?= money($s['price'], false) ?></span></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="offer-pics">
        <a href="<?= url('book') ?>" aria-label="رزرو نوبت"><figure class="pl-photo"><img src="<?= asset('img/work-shears.jpg') ?>" alt="آرایشگر با قیچی و شانه موی مشتری را کوتاه می‌کند" width="1200" height="1500" loading="lazy" decoding="async"></figure></a>
        <a href="<?= url('lookbook') ?>" aria-label="دیدن مدل‌ها"><figure class="pl-photo"><img src="<?= asset('img/work-cut.jpg') ?>" alt="اصلاح موی مشتری روی صندلی" width="1200" height="1500" loading="lazy" decoding="async"></figure></a>
      </div>
    </div>
    <p class="muted mt-5">قیمت‌ها به تومان است.</p>
  </div>
</section>

<section class="section" id="barbers" aria-labelledby="barbers-h">
  <div class="wrap">
    <div class="section-head">
      <h2 id="barbers-h">آرایشگرهای ما</h2>
      <p>هر کدام کاری را که بهتر از همه بلدند انجام می‌دهند.</p>
    </div>
    <div class="cards cards--3 cards--swipe">
      <?php foreach ($staff as $s): ?>
        <a class="card barber" href="<?= url('barbers/' . $s['slug']) ?>">
          <figure class="card__media card__media--portrait"><img src="<?= e(upload_url($s['photo'], asset('img/chair.jpg'))) ?>" alt="<?= e($s['name']) ?>" width="800" height="1000" loading="lazy" decoding="async"></figure>
          <div class="card__body">
            <h3><?= e($s['name']) ?></h3>
            <p class="card__meta"><?= e($s['title']) ?></p>
            <?php if ($s['specialties']): ?><div class="tags"><?php foreach (array_filter(explode(',', $s['specialties'])) as $t): ?><span class="tag"><?= e(trim($t)) ?></span><?php endforeach; ?></div><?php endif; ?>
            <div class="card__foot">
              <span class="muted"><?= $s['rating']['count'] ? '<span class="stars" aria-hidden="true">★</span> ' . fa_digits(number_format($s['rating']['avg'], 1)) . ' (' . fa_digits($s['rating']['count']) . ' نظر)' : 'صندلی ' . fa_digits((string)$s['chair_no']) ?></span>
              <span class="link">نوبت با <?= e(explode(' ', $s['name'])[0]) ?></span>
            </div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section" id="visit-story" data-moment="photo-chapters" aria-labelledby="story-h">
  <div class="wrap mo-ph">
    <div class="mo-ph__head"><h2 id="story-h">یک نوبت، از در تا آینه</h2><p>هر نوبت را با زمان کافی می‌چینیم؛ این چهار قدم در هر اصلاح تکرار می‌شود.</p></div>
    <ol class="mo-ph__list">
      <li class="mo-ph__ch">
        <figure class="mo-ph__pic"><img src="<?= asset('img/interior-lux.jpg') ?>" alt="صندلی‌های چرمی زیر نور گرم سالن" width="1600" height="2000" loading="lazy" decoding="async"></figure>
        <h3>چای یا اسپرسو، و دو دقیقه حرف</h3>
        <p>موقع رزرو گفته‌ای چه می‌نوشی و اهل گپ هستی یا سکوت. آرایشگر عکس مدل یا یادداشت دفعه قبلت را جلوی چشم دارد.</p>
      </li>
      <li class="mo-ph__ch">
        <figure class="mo-ph__pic"><img src="<?= asset('img/work-razor.jpg') ?>" alt="خط‌زنی کنار سر با تیغ" width="1200" height="1500" loading="lazy" decoding="async"></figure>
        <h3>اصلاح، بدون عجله</h3>
        <p>زمان هر خدمت جداگانه حساب شده؛ نوبت بعدی پشت در منتظر نمی‌ماند و کار نیمه‌کاره تمام نمی‌شود.</p>
      </li>
      <li class="mo-ph__ch">
        <figure class="mo-ph__pic"><img src="<?= asset('img/work-beard.jpg') ?>" alt="فرم دادن ریش با قیچی" width="1200" height="1200" loading="lazy" decoding="async"></figure>
        <h3>ریش و حوله داغ</h3>
        <p>خط گونه و گردن با تیغ، روغن ریش و افترشیو بدون الکل برای پوست حساس.</p>
      </li>
      <li class="mo-ph__ch">
        <figure class="mo-ph__pic"><img src="<?= asset('img/tools.jpg') ?>" alt="ماشین اصلاح، شانه و محصولات حالت‌دهنده روی میز" width="1200" height="1200" loading="lazy" decoding="async"></figure>
        <h3>همان محصولی که روی موهایت زدیم</h3>
        <p>آرایشگر محصولاتی را که استفاده کرده در پرونده‌ات ثبت می‌کند و یک ساعت بعد پیامکش با تخفیف به دستت می‌رسد.</p>
      </li>
    </ol>
  </div>
</section>

<?php if ($products && Settings::bool('shop_enabled')): ?>
<section class="section section--alt" id="shop" aria-labelledby="shop-h">
  <div class="wrap">
    <div class="section-head">
      <h2 id="shop-h">محصولاتی که روی صندلی استفاده می‌کنیم</h2>
      <a class="link" href="<?= url('shop/quiz') ?>">کدام حالت‌دهنده برای موی من؟<svg class="arr" viewBox="0 0 12 12" aria-hidden="true"><path d="M11 6H2M5.5 2.5 2 6l3.5 3.5" fill="none" stroke="currentColor" stroke-width="1.5"/></svg></a>
    </div>
    <div class="cards cards--4">
      <?php foreach ($products as $p): ?><?= View::partial('partials/product-card', ['p' => $p]) ?><?php endforeach; ?>
    </div>
    <div class="btn-row mt-6"><a class="btn btn--ghost" href="<?= url('shop') ?>">همه محصولات</a></div>
  </div>
</section>
<?php endif; ?>

<?php if ($reviews): ?>
<section class="section section--tight" aria-labelledby="rev-h">
  <div class="wrap">
    <h2 id="rev-h" class="mb">مشتری‌ها چه گفته‌اند</h2>
    <div class="cards cards--3 mt-6">
      <?php foreach ($reviews as $r): ?>
        <figure class="card"><div class="card__body"><span class="stars" aria-label="<?= fa_digits($r['rating']) ?> از ۵"><?= str_repeat('★', (int)$r['rating']) ?></span><blockquote class="prose" style="margin:0"><?= e(str_limit($r['comment'], 220)) ?></blockquote><figcaption class="muted"><?= e($r['uname'] ?: 'مشتری') ?><?= $r['sname'] ? '، ' . e($r['sname']) : '' ?></figcaption></div></figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="close" aria-labelledby="close-h">
  <div class="wrap">
    <div class="close__head">
      <div>
        <h2 id="close-h">نوبت بعدی‌ات را همین حالا بگیر</h2>
        <p>انتخاب آرایشگر، روز و ساعت؛ تایید با یک پیامک.</p>
      </div>
      <div class="btn-row">
        <a class="btn btn--lg" href="<?= url('book') ?>">رزرو نوبت</a>
        <a class="btn btn--ghost btn--lg" href="<?= url('gift') ?>">کارت هدیه</a>
      </div>
    </div>
    <p class="close__word" aria-hidden="true"><?= e($site) ?></p>
  </div>
</section>
