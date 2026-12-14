<?php
$site = (string)setting('site_name');
$hours = today_hours();
$todayW = iran_weekday(date('Y-m-d'));
?>
<footer class="footer">
  <div class="wrap">
    <div class="footer__cols">
      <div class="stack-3">
        <h4>سر بزنید</h4>
        <?php if (setting('address') || setting('district')): ?>
          <address>
            <?php if ($mu = setting('map_url')): ?><a href="<?= e($mu) ?>" rel="noopener" target="_blank"><?php endif; ?>
            <?= e(join_parts([setting('city'), setting('district'), setting('address')])) ?>
            <?php if ($mu): ?></a><?php endif; ?>
          </address>
        <?php else: ?>
          <p><?= e(setting('city')) ?></p>
        <?php endif; ?>
        <?php if ($ph = setting('phone')): ?><p><a href="tel:<?= e(en_digits($ph)) ?>" class="ltr"><?= e(fa_digits($ph)) ?></a></p><?php endif; ?>
        <ul class="hours" aria-label="ساعت کاری">
          <?php for ($w = 0; $w < 7; $w++): ?>
            <li class="<?= $w === $todayW ? 'is-today' : '' ?>"><span><?= weekday_name($w) ?></span><span class="tnum"><?= isset($hours[$w]) ? fa_digits($hours[$w][0] . ' تا ' . $hours[$w][1]) : 'تعطیل' ?></span></li>
          <?php endfor; ?>
        </ul>
      </div>
      <div>
        <h4>نوبت</h4>
        <ul>
          <li><a href="<?= url('book') ?>">رزرو نوبت</a></li>
          <li><a href="<?= url('services') ?>">خدمات و قیمت</a></li>
          <li><a href="<?= url('barbers') ?>">آرایشگران</a></li>
          <li><a href="<?= url('lookbook') ?>">مدل‌ها</a></li>
          <li><a href="<?= url('account/bookings') ?>">نوبت‌های من</a></li>
        </ul>
      </div>
      <div>
        <h4>فروشگاه و هدیه</h4>
        <ul>
          <?php if (Settings::bool('shop_enabled')): ?>
          <li><a href="<?= url('shop') ?>">محصولات</a></li>
          <li><a href="<?= url('shop/quiz') ?>">کدام حالت‌دهنده؟</a></li>
          <?php endif; ?>
          <li><a href="<?= url('club') ?>">اشتراک ماهانه</a></li>
          <li><a href="<?= url('gift') ?>">کارت هدیه</a></li>
        </ul>
      </div>
      <div>
        <h4>راهنما</h4>
        <ul>
          <li><a href="<?= url('faq') ?>">سوال‌های پرتکرار</a></li>
          <li><a href="<?= url('page/terms') ?>">قوانین و لغو نوبت</a></li>
          <li><a href="<?= url('page/privacy') ?>">حریم خصوصی</a></li>
          <li><a href="<?= url('page/about') ?>">درباره ما</a></li>
          <?php if ($ig = setting('instagram')): ?><li><a href="https://instagram.com/<?= e(ltrim((string)$ig, '@')) ?>" rel="noopener" target="_blank">اینستاگرام</a></li><?php endif; ?>
          <?php if ($tg = setting('telegram')): ?><li><a href="https://t.me/<?= e(ltrim((string)$tg, '@')) ?>" rel="noopener" target="_blank">تلگرام</a></li><?php endif; ?>
        </ul>
        <?php if ($en = setting('enamad_code')): ?><div class="mt-4"><?= $en /* eNamad snippet pasted by the admin */ ?></div><?php endif; ?>
      </div>
    </div>
    <div class="footer__legal">
      <span>© <?= fa_digits(Jalali::format(date('Y-m-d'), 'Y')) ?> <?= e($site) ?></span>
      <span>عکس‌ها: <a href="https://unsplash.com" rel="noopener" target="_blank">Unsplash</a></span>
    </div>
  </div>
</footer>
