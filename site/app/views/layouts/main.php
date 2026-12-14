<?php
$site = (string)setting('site_name');
$title = isset($pageTitle) && $pageTitle !== $site && !str_starts_with((string)$pageTitle, $site) ? $pageTitle . ' | ' . $site : ($pageTitle ?? $site);
$desc = $metaDesc ?? setting('site_description');
$nav = $navCurrent ?? '';
$user = auth();
$cartCount = Settings::bool('shop_enabled') ? cart()->count() : 0;
$logo = setting('logo');
$og = $ogImage ?? upload_url((string)setting('hero_image'));
$links = [
    'services' => ['services', 'خدمات و قیمت'],
    'barbers' => ['barbers', 'آرایشگران'],
    'lookbook' => ['lookbook', 'مدل‌ها'],
    'shop' => ['shop', 'فروشگاه'],
    'club' => ['club', 'اشتراک'],
    'contact' => ['contact', 'آدرس'],
];
if (!Settings::bool('shop_enabled')) unset($links['shop']);
?><!doctype html>
<html lang="fa" dir="rtl" data-type="place">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e(str_limit((string)$desc, 160)) ?>">
<?php if (!empty($noindex)): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
<meta name="theme-color" content="#f7f3ec">
<meta name="site-kind" content="other"><meta name="page-type" content="place"><meta name="page-kind" content="place">
<meta property="og:type" content="website">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e(str_limit((string)$desc, 200)) ?>">
<meta property="og:image" content="<?= e(preg_match('~^https?://~', $og) ? $og : abs_url(ltrim(substr($og, strlen(base_path_url())), '/'))) ?>">
<meta property="og:locale" content="fa_IR">
<?php if ($gv = setting('google_verify')): ?><meta name="google-site-verification" content="<?= e($gv) ?>"><?php endif; ?>
<link rel="canonical" href="<?= e(abs_url(ltrim(substr(strtok($_SERVER['REQUEST_URI'] ?? '/', '?'), strlen(base_path_url())), '/'))) ?>">
<link rel="manifest" href="<?= url('manifest.webmanifest') ?>">
<link rel="icon" href="<?= asset('img/icon.svg') ?>" type="image/svg+xml">
<link rel="apple-touch-icon" href="<?= asset('img/icon-192.png') ?>">
<link rel="preload" href="<?= url('assets/fonts/Vazirmatn.woff2') ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= url('assets/fonts/Estedad.woff2') ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<script type="module" src="<?= asset('js/app.js') ?>"></script>
<?php if (!empty($isHome)): ?>
<script type="application/ld+json"><?= json_encode([
    '@context' => 'https://schema.org', '@type' => 'HairSalon', 'name' => $site, 'description' => (string)setting('site_description'),
    'url' => abs_url(), 'image' => abs_url('assets/img/hero.jpg'), 'telephone' => (string)setting('phone') ?: null,
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => (string)setting('address'), 'addressLocality' => (string)setting('city'), 'addressCountry' => 'IR'],
    'priceRange' => '$$',
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<?php endif; ?>
</head>
<body class="<?= empty($hideBar) ? 'has-bar' : '' ?>">
<a class="skip-link" href="#main">پرش به محتوا</a>
<header class="nav" data-nav>
  <div class="wrap nav__bar">
    <a class="nav__logo" href="<?= url('/') ?>" aria-label="<?= e($site) ?>، صفحه اصلی">
      <?php if ($logo): ?><img src="<?= e(upload_url($logo)) ?>" alt="" width="120" height="36"><?php else: ?><?= brand_mark() ?><?php endif; ?>
      <span><?= e($site) ?></span>
    </a>
    <nav class="nav__links" id="main-menu" aria-label="منوی اصلی">
      <?php foreach ($links as $key => [$href, $label]): ?>
        <a class="nav__link" href="<?= url($href) ?>"<?= $nav === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
      <?php if (!$user): ?><a class="nav__link nav__link--m" href="<?= url('login') ?>">ورود</a><?php endif; ?>
    </nav>
    <div class="nav__actions">
      <?php if (Settings::bool('shop_enabled')): ?>
      <a class="nav__icon" href="<?= url('cart') ?>" aria-label="سبد خرید<?= $cartCount ? '، ' . fa_digits($cartCount) . ' کالا' : '' ?>"><?= icon('cart') ?><?php if ($cartCount): ?><span class="nav__badge" data-cart-count><?= fa_digits($cartCount) ?></span><?php endif; ?></a>
      <?php endif; ?>
      <a class="nav__icon" href="<?= url($user ? (Auth::isStaff() ? 'admin' : 'account') : 'login') ?>" aria-label="<?= $user ? 'حساب من' : 'ورود' ?>"><?= icon('user') ?></a>
      <a class="btn btn--sm" href="<?= url('book') ?>">رزرو نوبت</a>
      <button class="nav__toggle" type="button" aria-expanded="false" aria-controls="main-menu" aria-label="منو" data-nav-toggle><?= icon('menu') ?></button>
    </div>
  </div>
</header>

<?php $fl = flashes(); if ($fl): ?>
<div class="flashes" role="status" aria-live="polite">
  <?php foreach ($fl as $f): ?><div class="alert alert--<?= $f['type'] === 'ok' ? 'ok' : ($f['type'] === 'error' ? 'error' : 'warn') ?>" data-flash><?= e($f['msg']) ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<main id="main">
<?= $content ?>
</main>

<?= View::partial('partials/footer') ?>

<?php if (empty($hideBar) && Settings::bool('booking_enabled')): ?>
<nav class="actionbar" data-actionbar aria-label="رزرو سریع">
  <a class="btn" href="<?= url('book') ?>">رزرو نوبت</a>
  <?php if ($ph = setting('phone')): ?><a class="btn btn--ghost" href="tel:<?= e(en_digits($ph)) ?>">تماس</a><?php endif; ?>
</nav>
<?php endif; ?>
</body>
</html>
