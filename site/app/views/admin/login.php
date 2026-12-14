<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title>ورود به پنل | <?= e(setting('site_name')) ?></title>
<link rel="stylesheet" href="<?= asset('css/app.css') ?>"><link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body class="adm">
<main class="login-adm">
  <div class="box stack-5">
    <div class="stack-2"><p class="adm-brand" style="color:var(--ink);padding:0"><?= brand_mark() ?><span><?= e(setting('site_name')) ?></span></p><h1 style="font-size:22px">ورود به پنل مدیریت</h1></div>
    <?php foreach (flashes() as $f): ?><div class="alert alert--<?= $f['type'] === 'ok' ? 'ok' : 'error' ?>" role="alert"><?= e($f['msg']) ?></div><?php endforeach; ?>
    <?php if ($step === '2fa'): ?>
      <form method="post" action="<?= url('admin/login/2fa') ?>" class="stack-4">
        <?= csrf_field() ?>
        <div class="field"><label for="code">کد پیامک‌شده</label><input class="input otp-input" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required autofocus></div>
        <button class="btn btn--block">تایید</button>
      </form>
    <?php else: ?>
      <form method="post" action="<?= url('admin/login') ?>" class="stack-4">
        <?= csrf_field() ?>
        <div class="field"><label for="m">موبایل</label><input class="input ltr" id="m" name="mobile" inputmode="tel" autocomplete="username" required autofocus></div>
        <div class="field"><label for="p">رمز عبور</label><input class="input ltr" id="p" name="password" type="password" autocomplete="current-password" required></div>
        <button class="btn btn--block">ورود</button>
      </form>
    <?php endif; ?>
    <p class="hint-s"><a class="link" href="<?= url('/') ?>">بازگشت به سایت</a></p>
  </div>
</main>
</body>
</html>
