<?php $hours = today_hours(); $todayW = iran_weekday(date('Y-m-d')); ?>
<header class="page-head wrap">
  <h1>آدرس و تماس</h1>
</header>
<section class="section section--tight" style="padding-top:0">
  <div class="wrap visit-grid">
    <div class="visit">
      <div class="visit__cols">
        <div class="stack-4">
          <address><?= e(join_parts([setting('city'), setting('district')])) ?><?php if (setting('address')): ?><br><span class="muted"><?= e(setting('address')) ?></span><?php endif; ?></address>
          <?php if ($ph = setting('phone')): ?><p><a class="link ltr" href="tel:<?= e(en_digits($ph)) ?>"><?= e(fa_digits($ph)) ?></a></p><?php endif; ?>
          <div class="btn-row">
            <?php if ($mu = setting('map_url')): ?><a class="btn btn--ghost" href="<?= e($mu) ?>" target="_blank" rel="noopener">مسیریابی</a><?php endif; ?>
            <?php if ($ig = setting('instagram')): ?><a class="btn btn--ghost" href="https://instagram.com/<?= e(ltrim((string)$ig, '@')) ?>" target="_blank" rel="noopener">اینستاگرام</a><?php endif; ?>
          </div>
        </div>
        <ul class="hours" aria-label="ساعت کاری">
          <?php for ($w = 0; $w < 7; $w++): ?>
            <li class="<?= $w === $todayW ? 'is-today' : '' ?>"><span><?= weekday_name($w) ?></span><span class="tnum"><?= isset($hours[$w]) ? fa_digits($hours[$w][0] . ' تا ' . $hours[$w][1]) : 'تعطیل' ?></span></li>
          <?php endfor; ?>
        </ul>
      </div>
      <a class="btn btn--lg" href="<?= url('book') ?>" style="align-self:flex-start">رزرو نوبت<?= arr() ?></a>
    </div>
    <figure class="pl-photo"><img src="<?= asset('img/interior-room.jpg') ?>" alt="فضای داخلی سالن" width="1600" height="1067" loading="lazy" decoding="async"></figure>
  </div>
</section>
