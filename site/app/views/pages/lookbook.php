<?php
$faces = ['' => 'همه', 'oval' => 'کشیده و بیضی', 'round' => 'گرد', 'square' => 'زاویه‌دار', 'long' => 'باریک و بلند'];
$hairs = ['' => 'همه', 'straight' => 'صاف', 'wavy' => 'موج‌دار', 'curly' => 'فر', 'thin' => 'نازک'];
?>
<header class="page-head wrap">
  <h1>مدل‌ها</h1>
  <p>فرم صورت و جنس مویت را انتخاب کن تا مدل‌هایی که به تو می‌آید را ببینی. روی هر مدل بزنی، همان را رزرو می‌کنی و عکسش برای آرایشگر فرستاده می‌شود.</p>
</header>
<section class="section section--tight" style="padding-top:0">
  <div class="wrap">
    <form class="filters" method="get" action="<?= url('lookbook') ?>">
      <fieldset style="border:0;padding:0;margin:0">
        <legend class="t-label" style="margin-bottom:8px">فرم صورت</legend>
        <div class="seg">
          <?php foreach ($faces as $k => $l): ?><input type="radio" name="face" id="f-<?= $k ?: 'all' ?>" value="<?= $k ?>" <?= checked($face === $k) ?> data-autosubmit><label for="f-<?= $k ?: 'all' ?>"><?= $l ?></label><?php endforeach; ?>
        </div>
      </fieldset>
      <fieldset style="border:0;padding:0;margin:0">
        <legend class="t-label" style="margin-bottom:8px">جنس مو</legend>
        <div class="seg">
          <?php foreach ($hairs as $k => $l): ?><input type="radio" name="hair" id="h-<?= $k ?: 'all' ?>" value="<?= $k ?>" <?= checked($hair === $k) ?> data-autosubmit><label for="h-<?= $k ?: 'all' ?>"><?= $l ?></label><?php endforeach; ?>
        </div>
      </fieldset>
      <noscript><button class="btn btn--sm">نمایش</button></noscript>
    </form>

    <?php if (!$items): ?>
      <p class="empty">برای این ترکیب هنوز مدلی ثبت نشده. <a class="link" href="<?= url('lookbook') ?>">همه مدل‌ها</a></p>
    <?php else: ?>
      <div class="cards cards--3">
        <?php foreach ($items as $g): ?>
          <a class="card" href="<?= url('book', ['style' => $g['id']]) ?>">
            <figure class="card__media card__media--portrait"><img src="<?= e(upload_url($g['image'])) ?>" alt="<?= e($g['title'] ?: 'مدل مو') ?>" width="800" height="1000" loading="lazy" decoding="async"></figure>
            <div class="card__body">
              <h2 class="card__title" style="min-height:0"><?= e($g['title'] ?: 'مدل مو') ?></h2>
              <p class="card__meta"><?= e(implode('، ', array_filter([$g['svname'], $g['sname']]))) ?></p>
              <div class="card__foot"><span class="link">رزرو همین مدل<?= arr() ?></span></div>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
