<header class="page-head wrap">
  <h1>آرایشگرها</h1>
  <p>نمونه کارها، تخصص و نظر مشتری‌ها را ببینید و با کسی نوبت بگیرید که سبکش را دوست دارید.</p>
</header>
<section class="section section--tight" style="padding-top:0">
  <div class="wrap">
    <div class="cards cards--3">
      <?php foreach ($staff as $s): ?>
        <a class="card barber" href="<?= url('barbers/' . $s['slug']) ?>">
          <figure class="card__media card__media--portrait"><img src="<?= e(upload_url($s['photo'], asset('img/chair.jpg'))) ?>" alt="<?= e($s['name']) ?>" width="800" height="1000" loading="lazy" decoding="async"></figure>
          <div class="card__body">
            <h2 style="font-size:22px"><?= e($s['name']) ?></h2>
            <p class="card__meta"><?= e($s['title']) ?></p>
            <?php if ($s['specialties']): ?><div class="tags"><?php foreach (array_filter(explode(',', $s['specialties'])) as $t): ?><span class="tag"><?= e(trim($t)) ?></span><?php endforeach; ?></div><?php endif; ?>
            <div class="card__foot">
              <span class="muted"><?= $s['rating']['count'] ? '<span class="stars" aria-hidden="true">★</span> ' . fa_digits(number_format($s['rating']['avg'], 1)) . ' (' . fa_digits($s['rating']['count']) . ' نظر)' : ((int)$s['accepts_online'] ? 'نوبت آنلاین' : 'فقط حضوری') ?></span>
              <span class="link">پروفایل<?= arr() ?></span>
            </div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
