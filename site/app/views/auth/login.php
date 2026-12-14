<?php $step = input('step') === 'code' && !empty($_SESSION['otp_mobile']) ? 'code' : 'mobile'; ?>
<section class="auth">
  <div class="auth__form" data-otp data-otp-page>
    <div class="stack-3">
      <h1 style="font-size:var(--t-h2)">ورود یا ثبت‌نام</h1>
      <p class="muted">رمز عبور لازم نیست؛ یک کد ۵ رقمی به موبایلت پیامک می‌شود.</p>
    </div>

    <form method="post" action="<?= url('auth/send') ?>" class="stack-4<?= $step === 'code' ? ' hide' : '' ?>" data-otp-send novalidate>
      <?= csrf_field() ?>
      <div class="field">
        <label for="mobile">شماره موبایل</label>
        <input class="input ltr" id="mobile" name="mobile" type="tel" inputmode="numeric" autocomplete="tel" placeholder="09xxxxxxxxx" maxlength="14" required value="<?= e($_SESSION['otp_mobile'] ?? '') ?>" autofocus>
        <p class="err" data-otp-err role="alert"></p>
      </div>
      <button class="btn btn--lg btn--block">دریافت کد</button>
    </form>

    <form method="post" action="<?= url('auth/verify') ?>" class="stack-4<?= $step === 'code' ? '' : ' hide' ?>" data-otp-verify novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="mobile" value="<?= e($_SESSION['otp_mobile'] ?? '') ?>" data-otp-mobile>
      <p data-otp-msg>کد پیامک‌شده به <span class="ltr" data-otp-to><?= e(fa_digits(mask_mobile((string)($_SESSION['otp_mobile'] ?? '')))) ?></span> را وارد کن.</p>
      <div class="field">
        <label for="code">کد ۵ رقمی</label>
        <input class="input otp-input" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9۰-۹]*" maxlength="5" required>
        <p class="err" data-otp-err role="alert"></p>
      </div>
      <div class="field hide" data-otp-name>
        <label for="name">نام و نام خانوادگی</label>
        <input class="input" id="name" name="name" autocomplete="name" maxlength="100">
        <p class="hint">برای اولین ورود؛ آرایشگر با این نام صدایت می‌کند.</p>
      </div>
      <button class="btn btn--lg btn--block">ورود</button>
      <p class="muted" style="font-size:14px;display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
        <button type="button" class="link" style="border:0;background-color:transparent;cursor:pointer" data-otp-edit>تغییر شماره</button>
        <button type="button" class="link" style="border:0;background-color:transparent;cursor:pointer" data-otp-resend disabled>ارسال دوباره</button>
      </p>
    </form>
    <p class="muted" style="font-size:14px">با ورود، <a class="link" href="<?= url('page/terms') ?>">قوانین</a> و <a class="link" href="<?= url('page/privacy') ?>">حریم خصوصی</a> را می‌پذیری.</p>
  </div>
  <figure class="auth__media"><img src="<?= asset('img/interior-chair.jpg') ?>" alt="" width="1600" height="1067" decoding="async"></figure>
</section>
