<?php
$navItems = ['index' => ['account', 'خلاصه'], 'bookings' => ['account/bookings', 'نوبت‌ها'], 'orders' => ['account/orders', 'سفارش‌ها'], 'wallet' => ['account/wallet', 'کیف پول'], 'club' => ['account/club', 'اشتراک و امتیاز'], 'style' => ['account/style', 'حافظه استایل'], 'profile' => ['account/profile', 'مشخصات']];
if (!Settings::bool('shop_enabled')) unset($navItems['orders']);
?>
<div class="wrap acc">
  <nav class="acc__nav" aria-label="حساب کاربری">
    <?php foreach ($navItems as $k => [$href, $label]): ?><a href="<?= url($href) ?>"<?= ($accCurrent ?? '') === $k ? ' aria-current="page"' : '' ?>><?= $label ?></a><?php endforeach; ?>
    <form method="post" action="<?= url('logout') ?>"><?= csrf_field() ?><button class="acc__out">خروج</button></form>
  </nav>
  <div>
