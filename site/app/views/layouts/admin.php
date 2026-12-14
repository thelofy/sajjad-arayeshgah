<?php
$me = auth();
$cur = $admCurrent ?? '';
$pendingReviews = Auth::can('reviews') ? (int)DB::val("SELECT COUNT(*) FROM reviews WHERE status='pending'") : 0;
$newOrders = Auth::can('orders') ? (int)DB::val("SELECT COUNT(*) FROM orders WHERE status IN ('paid','processing')") : 0;
$nav = [
    '' => [
        ['dashboard', 'admin', 'داشبورد', 'home', 'dashboard'],
        ['calendar', 'admin/calendar', 'تقویم نوبت‌ها', 'calendar', 'calendar'],
        ['bookings', 'admin/bookings', 'فهرست نوبت‌ها', 'list', 'bookings'],
        ['waitlist', 'admin/waitlist', 'لیست انتظار', 'clock', 'waitlist'],
        ['customers', 'admin/customers', 'مشتری‌ها', 'users', 'customers'],
    ],
    'سالن' => [
        ['services', 'admin/services', 'خدمات و قیمت', 'scissors', 'services'],
        ['staff', 'admin/staff', 'آرایشگرها و ساعت کاری', 'user', 'staff'],
        ['offpeak', 'admin/offpeak', 'تخفیف ساعت خلوت', 'bolt', 'services'],
        ['holidays', 'admin/holidays', 'تعطیلات', 'calendar', 'services'],
    ],
    'فروشگاه' => [
        ['orders', 'admin/orders', 'سفارش‌ها', 'box', 'orders', $newOrders],
        ['products', 'admin/products', 'محصولات', 'tag', 'shop'],
        ['coupons', 'admin/coupons', 'کد تخفیف', 'gift', 'coupons'],
        ['giftcards', 'admin/giftcards', 'کارت هدیه', 'gift', 'giftcards'],
        ['memberships', 'admin/memberships', 'اشتراک‌ها', 'star', 'memberships'],
        ['chairs', 'admin/chairs', 'QR صندلی‌ها', 'qr', 'shop'],
    ],
    'محتوا' => [
        ['reviews', 'admin/reviews', 'نظرها', 'star', 'reviews', $pendingReviews],
        ['gallery', 'admin/gallery', 'نمونه کار و مدل‌ها', 'image', 'gallery'],
        ['pages', 'admin/pages', 'صفحه‌ها و سوال‌ها', 'edit', 'content'],
    ],
    'گزارش و تنظیمات' => [
        ['reports', 'admin/reports', 'گزارش‌ها', 'chart', 'reports'],
        ['commissions', 'admin/commissions', 'پورسانت آرایشگرها', 'wallet', 'reports'],
        ['payments', 'admin/payments', 'پرداخت‌ها', 'wallet', 'payments'],
        ['sms', 'admin/sms', 'پنل پیامک', 'sms', 'sms'],
        ['settings', 'admin/settings', 'تنظیمات', 'settings', 'settings'],
        ['users', 'admin/users', 'کاربران پنل', 'users', 'users'],
        ['logs', 'admin/logs', 'گزارش فعالیت', 'list', 'logs'],
    ],
];
?><!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e(($pageTitle ?? 'مدیریت') . ' | ' . setting('site_name')) ?></title>
<link rel="icon" href="<?= asset('img/icon.svg') ?>" type="image/svg+xml">
<link rel="preload" href="<?= url('assets/fonts/Vazirmatn.woff2') ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
<script type="module" src="<?= asset('js/admin.js') ?>"></script>
</head>
<body class="adm">
<?= csrf_field() ?>
<div class="adm-shell" data-adm>
  <aside class="adm-side" aria-label="منوی مدیریت">
    <a class="adm-brand" href="<?= url('admin') ?>"><?= brand_mark() ?><span><?= e(setting('site_name')) ?></span></a>
    <nav class="adm-nav">
      <?php foreach ($nav as $group => $items):
        $visible = array_filter($items, fn($i) => Auth::can($i[4]));
        if (!$visible) continue; ?>
        <?php if ($group !== ''): ?><p class="adm-nav__group"><?= e($group) ?></p><?php endif; ?>
        <?php foreach ($visible as $i): ?>
          <a href="<?= url($i[1]) ?>"<?= $cur === $i[0] ? ' aria-current="page"' : '' ?>><?= icon($i[3]) ?><span><?= e($i[2]) ?></span><?php if (!empty($i[5])): ?><span class="count"><?= fa_digits($i[5]) ?></span><?php endif; ?></a>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </nav>
    <div class="adm-side__foot">
      <span><?= e($me['name'] ?: $me['mobile']) ?>، <?= e(['admin' => 'مدیر کل', 'manager' => 'مدیر', 'reception' => 'پذیرش', 'barber' => 'آرایشگر'][$me['role']] ?? '') ?></span>
      <a href="<?= url('admin/profile') ?>">رمز و پروفایل</a>
      <a href="<?= url('/') ?>" target="_blank" rel="noopener">مشاهده سایت</a>
      <form method="post" action="<?= url('admin/logout') ?>"><?= csrf_field() ?><button>خروج</button></form>
    </div>
  </aside>
  <div class="adm-main">
    <header class="adm-top">
      <button class="adm-burger" type="button" aria-label="منو" data-adm-burger><?= icon('menu') ?></button>
      <h1><?= e($pageTitle ?? 'مدیریت') ?></h1>
      <div class="adm-top__actions"><?= $topActions ?? '' ?></div>
    </header>
    <?php $fl = flashes(); if ($fl): ?>
      <div class="flashes" role="status" aria-live="polite"><?php foreach ($fl as $f): ?><div class="alert alert--<?= $f['type'] === 'ok' ? 'ok' : ($f['type'] === 'error' ? 'error' : 'warn') ?>" data-flash><?= e($f['msg']) ?></div><?php endforeach; ?></div>
    <?php endif; ?>
    <main class="adm-body" id="main"><?= $content ?></main>
  </div>
</div>
</body>
</html>
