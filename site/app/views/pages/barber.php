<?php $first = explode(' ', $barber['name'])[0]; ?>
<div class="wrap">
<section class="product" style="padding-bottom:var(--s-7)">
  <figure class="product__media" style="aspect-ratio:4/5"><img src="<?= e(upload_url($barber['photo'], asset('img/chair.jpg'))) ?>" alt="<?= e($barber['name']) ?>" width="900" height="1125" fetchpriority="high"></figure>
  <div class="product__info">
    <p class="crumbs"><a href="<?= url('barbers') ?>">آرایشگرها</a> / <?= e($barber['name']) ?></p>
    <h1 style="font-size:var(--t-h2)"><?= e($barber['name']) ?></h1>
    <p class="muted"><?= e($barber['title']) ?><?= $barber['chair_no'] ? '، صندلی ' . fa_digits((string)$barber['chair_no']) : '' ?></p>
    <?php if ($barber['rating']['count']): ?><p><span class="stars" aria-hidden="true"><?= str_repeat('★', (int)round($barber['rating']['avg'])) ?></span> <?= fa_digits(number_format($barber['rating']['avg'], 1)) ?> از <?= fa_digits($barber['rating']['count']) ?> نظر</p><?php endif; ?>
    <?php if ($barber['specialties']): ?><div class="tags"><?php foreach (array_filter(explode(',', $barber['specialties'])) as $t): ?><span class="tag"><?= e(trim($t)) ?></span><?php endforeach; ?></div><?php endif; ?>
    <?php if ($barber['bio']): ?><div class="prose"><?= nl2br(e($barber['bio'])) ?></div><?php endif; ?>
    <?php if ($next): ?>
      <div>
        <p class="t-label">نزدیک‌ترین وقت‌های خالی <?= e($first) ?></p>
        <div class="free-today__list">
          <?php foreach ($next as $n): ?>
            <a class="chip" href="<?= url('book', ['service' => $services[0]['id'], 'staff' => $barber['id'], 'date' => $n['date'], 'time' => $n['time']]) ?>"><strong class="tnum"><?= fa_digits($n['time']) ?></strong><small><?= e(Jalali::dayLabel($n['date'])) ?></small></a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
    <div class="btn-row">
      <?php if ((int)$barber['accepts_online']): ?><a class="btn btn--lg" href="<?= url('book', ['staff' => $barber['id']]) ?>">نوبت با <?= e($first) ?><?= arr() ?></a><?php endif; ?>
      <?php if ($barber['instagram']): ?><a class="btn btn--ghost btn--lg" href="https://instagram.com/<?= e(ltrim((string)$barber['instagram'], '@')) ?>" target="_blank" rel="noopener">اینستاگرام</a><?php endif; ?>
    </div>
  </div>
</section>
</div>

<?php if ($services): ?>
<section class="section section--alt section--tight">
  <div class="wrap">
    <h2 class="t-label" style="font-size:15px">خدمات <?= e($first) ?></h2>
    <ul class="rows" style="columns:2 360px;column-gap:var(--s-7)">
      <?php foreach ($services as $s): ?>
        <li style="break-inside:avoid"><a class="rows__name" href="<?= url('book', ['service' => $s['id'], 'staff' => $barber['id']]) ?>"><?= e($s['name']) ?><small><?= minutes_label((int)$s['duration_min']) ?></small></a><span class="rows__value"><?= $s['price_from'] ? 'از ' : '' ?><?= money($s['eff_price']) ?></span></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>

<?php if ($works): ?>
<section class="section section--tight">
  <div class="wrap"><h2 class="mb">نمونه کارها</h2></div>
  <div class="wall mt-6">
    <?php foreach ($works as $w): ?>
      <a href="<?= url('book', ['style' => $w['id']]) ?>" aria-label="رزرو همین مدل<?= $w['title'] ? '، ' . e($w['title']) : '' ?>" class="pl-photo" style="display:block"><img src="<?= e(upload_url($w['image'])) ?>" alt="<?= e($w['title'] ?: 'نمونه کار') ?>" width="800" height="800" loading="lazy" decoding="async"></a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php if ($reviews): ?>
<section class="section section--tight">
  <div class="wrap">
    <h2>نظر مشتری‌ها</h2>
    <ul class="list mt-5">
      <?php foreach ($reviews as $r): ?>
        <li style="display:block">
          <p><span class="stars" aria-label="<?= fa_digits($r['rating']) ?> از ۵"><?= str_repeat('★', (int)$r['rating']) ?></span> <span class="muted"><?= e($r['uname'] ?: 'مشتری') ?>، <?= jdate($r['created_at'], 'j F Y') ?></span></p>
          <?php if ($r['comment']): ?><p class="mt-2"><?= e($r['comment']) ?></p><?php endif; ?>
          <?php if ($r['reply']): ?><p class="mt-2 muted" style="border-inline-start:2px solid var(--line);padding-inline-start:12px">پاسخ سالن: <?= e($r['reply']) ?></p><?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>
