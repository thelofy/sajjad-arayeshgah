<?php
$maxGroup = Settings::int('max_group_size', 4);
$cancelH = Settings::int('cancel_window_hours', 3);
$init = [
    'services' => array_map('intval', $pre['services']),
    'staff' => (int)$pre['staff'],
    'date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $pre['date']) ? $pre['date'] : '',
    'time' => preg_match('/^\d{2}:\d{2}$/', $pre['time']) ? $pre['time'] : '',
    'style' => $pre['style'] ? (int)$pre['style']['id'] : 0,
    'user' => $user ? ['name' => $user['name'], 'wallet' => (int)$user['wallet_balance'], 'wallet_label' => money($user['wallet_balance'])] : null,
    'maxGroup' => $maxGroup,
    'shop' => Settings::bool('shop_enabled'),
];
$durations = [];
foreach ($cats as $c) foreach ($c['services'] as $s) $durations[(int)$s['id']] = ['name' => $s['name'], 'price' => (int)$s['price'], 'min' => (int)$s['duration_min']];
$init['catalog'] = $durations;
?>
<div class="wrap">
  <header class="page-head" style="padding-bottom:var(--s-5)">
    <h1 style="font-size:var(--t-h2)">رزرو نوبت</h1>
    <?php if ($user && (int)$user['visits_count'] > 0 && !$last): ?>
      <p><a class="link" href="<?= url('book', ['repeat' => 1]) ?>"><?= icon('refresh') ?> تکرار اصلاح دفعه قبل</a></p>
    <?php endif; ?>
  </header>

  <div class="wiz" data-wizard>
    <script type="application/json" id="wiz-data"><?= json_encode($init, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    <?= csrf_field() ?>
    <div>
      <ol class="wiz__steps" aria-label="مراحل رزرو">
        <li data-tab="1" class="is-on">خدمت</li>
        <li data-tab="2">آرایشگر</li>
        <li data-tab="3">روز و ساعت</li>
        <li data-tab="4">جزئیات</li>
        <li data-tab="5">تایید</li>
      </ol>

      <!-- 1: services -->
      <section class="step is-on" data-step="1" aria-labelledby="s1-h">
        <h2 id="s1-h">چه کاری انجام بدهیم؟</h2>
        <p class="muted">می‌توانی چند خدمت را با هم انتخاب کنی؛ زمان نوبت خودکار حساب می‌شود.</p>
        <?php if ($last): ?><p class="alert alert--ok" style="margin-bottom:var(--s-5)">خدمات و آرایشگر نوبت قبلی‌ات انتخاب شد. فقط زمان را انتخاب کن.</p><?php endif; ?>
        <?php if ($pre['style']): ?>
          <div class="opt" style="margin-bottom:var(--s-5);cursor:default">
            <img src="<?= e(upload_url($pre['style']['image'])) ?>" alt="" width="64" height="64" style="width:64px;height:64px;object-fit:cover">
            <div class="opt__main"><p class="opt__title">مدل انتخابی: <?= e($pre['style']['title'] ?: 'از مدل‌ها') ?></p><p class="opt__desc">عکس این مدل همراه نوبت برای آرایشگر فرستاده می‌شود.</p></div>
          </div>
        <?php endif; ?>
        <?php foreach ($cats as $c): ?>
          <fieldset class="svc-group" style="border:0;padding:0;margin-inline:0">
            <legend><h3><?= e($c['name']) ?></h3></legend>
            <?php foreach ($c['services'] as $s): ?>
              <label class="opt">
                <input type="checkbox" name="svc" value="<?= (int)$s['id'] ?>"<?= checked(in_array((int)$s['id'], $init['services'], true)) ?>>
                <span class="opt__main"><span class="opt__title"><?= e($s['name']) ?></span><?php if ($s['description']): ?><span class="opt__desc" style="display:block"><?= e(str_limit($s['description'], 110)) ?></span><?php endif; ?></span>
                <span class="opt__side"><?= $s['price_from'] ? 'از ' : '' ?><?= money($s['price'], false) ?><small><?= minutes_label((int)$s['duration_min']) ?></small></span>
              </label>
            <?php endforeach; ?>
          </fieldset>
        <?php endforeach; ?>
      </section>

      <!-- 2: barber -->
      <section class="step" data-step="2" aria-labelledby="s2-h">
        <h2 id="s2-h">با کدام آرایشگر؟</h2>
        <p class="muted">اگر فرقی نمی‌کند، «اولین وقت آزاد» بیشترین ساعت‌ها را نشان می‌دهد.</p>
        <div data-staff-list role="radiogroup" aria-labelledby="s2-h"><p class="empty">در حال بارگذاری…</p></div>
      </section>

      <!-- 3: day & time -->
      <section class="step" data-step="3" aria-labelledby="s3-h">
        <h2 id="s3-h">چه روزی و چه ساعتی؟</h2>
        <p class="muted" data-offpeak-note>ساعت‌هایی که برچسب تخفیف دارند ارزان‌ترند.</p>
        <div class="days" data-days role="listbox" aria-label="روزها"></div>
        <div class="slots" data-slots aria-live="polite"></div>
        <div class="waitlist-box hide" data-waitlist>
          <div><p class="opt__title">ساعت دلخواهت پر است؟</p><p class="opt__desc">در لیست انتظار این روز بمان؛ اگر کسی لغو کند پیامک می‌گیری و ۱۰ دقیقه وقت برای تو نگه داشته می‌شود.</p></div>
          <button type="button" class="btn btn--ghost btn--sm" data-waitlist-join>عضویت در لیست انتظار</button>
        </div>
      </section>

      <!-- 4: details -->
      <section class="step" data-step="4" aria-labelledby="s4-h">
        <h2 id="s4-h">چند جزئیات کوچک</h2>
        <p class="muted">همه اختیاری‌اند و فقط برای اینکه حالت بهتر باشد.</p>
        <div class="prefs">
          <fieldset style="border:0;padding:0;margin:0">
            <legend class="label" style="margin-bottom:8px">نوشیدنی</legend>
            <div class="seg">
              <?php foreach (['espresso' => 'اسپرسو', 'tea' => 'چای', 'water' => 'آب', 'none' => 'هیچی'] as $k => $l): ?>
                <input type="radio" name="drink" id="d-<?= $k ?>" value="<?= $k ?>"<?= checked(($user['pref_drink'] ?? '') === $k) ?>><label for="d-<?= $k ?>"><?= $l ?></label>
              <?php endforeach; ?>
            </div>
          </fieldset>
          <fieldset style="border:0;padding:0;margin:0">
            <legend class="label" style="margin-bottom:8px">حین کار</legend>
            <div class="seg">
              <input type="radio" name="mode" id="m-chat" value="chat"<?= checked(($user['pref_mode'] ?? '') === 'chat') ?>><label for="m-chat">گپ بزنیم</label>
              <input type="radio" name="mode" id="m-quiet" value="quiet"<?= checked(($user['pref_mode'] ?? '') === 'quiet') ?>><label for="m-quiet">ترجیح می‌دهم ساکت باشم</label>
            </div>
          </fieldset>
        </div>
        <div class="field mt-5">
          <label for="w-note">توضیح برای آرایشگر</label>
          <textarea class="textarea" id="w-note" name="note" maxlength="500" placeholder="مثلا: کناره‌ها کوتاه، بالا بلند بماند"><?= e($pre['note']) ?></textarea>
        </div>

        <?php if ($maxGroup > 1): ?>
        <div class="mt-6">
          <p class="label">با دوستانت می‌آیی؟</p>
          <p class="muted" style="font-size:15px">تا <?= fa_digits($maxGroup - 1) ?> نفر دیگر، هم‌زمان روی صندلی‌های کناری.</p>
          <div class="guest-list mt-3" data-guests></div>
          <button type="button" class="btn btn--ghost btn--sm mt-3" data-guest-add><?= icon('plus') ?> افزودن همراه</button>
        </div>
        <?php endif; ?>

        <div class="mt-6 hide" data-upsell-box>
          <p class="label">همراه نوبت تحویل بگیر</p>
          <p class="muted" style="font-size:15px">محصول در سالن کنار گذاشته می‌شود و هنگام تسویه حساب می‌شود.</p>
          <div class="upsell mt-3" data-upsell></div>
        </div>

        <div class="field mt-6" style="max-width:420px">
          <label for="w-coupon">کد تخفیف</label>
          <div style="display:flex;gap:8px"><input class="input ltr" id="w-coupon" name="coupon" maxlength="32" autocomplete="off"><button type="button" class="btn btn--ghost" data-coupon-apply>اعمال</button></div>
          <p class="hint" data-coupon-msg aria-live="polite"></p>
        </div>
      </section>

      <!-- 5: confirm -->
      <section class="step" data-step="5" aria-labelledby="s5-h">
        <h2 id="s5-h">تایید نوبت</h2>
        <div class="panel hide" data-login-box>
          <p class="opt__title">برای ثبت نوبت شماره موبایلت را تایید کن</p>
          <p class="muted" style="font-size:15px;margin-bottom:var(--s-4)">یادآوری نوبت و لینک لغو به همین شماره پیامک می‌شود.</p>
          <div data-otp class="stack-4">
            <form class="stack-3" data-otp-send novalidate>
              <div class="field"><label for="wo-mobile">شماره موبایل</label><input class="input ltr" id="wo-mobile" name="mobile" type="tel" inputmode="numeric" autocomplete="tel" placeholder="09xxxxxxxxx" maxlength="14"><p class="err" data-otp-err role="alert"></p></div>
              <button class="btn btn--block">دریافت کد</button>
            </form>
            <form class="stack-3 hide" data-otp-verify novalidate>
              <input type="hidden" name="mobile" data-otp-mobile>
              <p style="font-size:15px">کد پیامک‌شده به <span class="ltr" data-otp-to></span></p>
              <div class="field"><label for="wo-code">کد ۵ رقمی</label><input class="input otp-input" id="wo-code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="5"><p class="err" data-otp-err role="alert"></p></div>
              <div class="field hide" data-otp-name><label for="wo-name">نام و نام خانوادگی</label><input class="input" id="wo-name" name="name" autocomplete="name" maxlength="100"></div>
              <button class="btn btn--block">تایید</button>
              <p style="display:flex;justify-content:space-between;font-size:14px"><button type="button" class="link" style="border:0;background-color:transparent;cursor:pointer" data-otp-edit>تغییر شماره</button><button type="button" class="link" style="border:0;background-color:transparent;cursor:pointer" data-otp-resend disabled>ارسال دوباره</button></p>
            </form>
          </div>
        </div>

        <div class="stack-4" data-confirm-box>
          <div class="field hide" data-name-box><label for="w-name">نام و نام خانوادگی</label><input class="input" id="w-name" name="name" maxlength="100" autocomplete="name"></div>
          <label class="check hide" data-wallet-box><input type="checkbox" name="use_wallet" value="1" checked> <span>پرداخت بیعانه از کیف پول (<span data-wallet-label></span>)</span></label>
          <label class="check"><input type="checkbox" name="agree" value="1" data-agree> <span>قوانین نوبت را می‌پذیرم: لغو یا جابه‌جایی تا <?= fa_digits($cancelH) ?> ساعت قبل از نوبت، آنلاین ممکن است.<?php if (Settings::bool('deposit_enabled')): ?> <?= Settings::get('deposit_refund_on_cancel') === 'wallet' ? 'بیعانه در لغو به‌موقع به کیف پولت برمی‌گردد و برای نوبت یا خرید بعدی قابل استفاده است (به کارت برنمی‌گردد).' : 'بیعانه در صورت لغو برگشت داده نمی‌شود.' ?><?php endif; ?> <a class="link" href="<?= url('page/terms') ?>" target="_blank">قوانین</a></span></label>
          <p class="err" data-submit-err role="alert" style="color:var(--bad)"></p>
          <button type="button" class="btn btn--lg btn--block" data-submit>ثبت نوبت</button>
        </div>
      </section>

      <div class="wiz__nav">
        <button type="button" class="btn btn--ghost" data-prev hidden><?= icon('arrow-r') ?> قبلی</button>
        <span data-mini class="muted" style="align-self:center;font-size:15px"></span>
        <button type="button" class="btn" data-next>ادامه <?= arr() ?></button>
      </div>
    </div>

    <aside class="summary" aria-label="خلاصه نوبت">
      <h3>خلاصه نوبت</h3>
      <dl>
        <dt>خدمات</dt><dd data-sum-services>—</dd>
        <dt>آرایشگر</dt><dd data-sum-staff>—</dd>
        <dt>زمان</dt><dd data-sum-time>—</dd>
        <dt>مدت</dt><dd data-sum-duration>—</dd>
        <dt class="hide" data-row-people>نفرات</dt><dd class="hide" data-row-people data-sum-people></dd>
        <dt class="hide" data-row-covered>اشتراک</dt><dd class="hide" data-row-covered data-sum-covered></dd>
        <dt class="hide" data-row-off>تخفیف ساعت خلوت</dt><dd class="hide" data-row-off data-sum-off></dd>
        <dt class="hide" data-row-disc>کد تخفیف</dt><dd class="hide" data-row-disc data-sum-disc></dd>
      </dl>
      <p class="total"><span>جمع</span><span data-sum-total>—</span></p>
      <p class="deposit hide" data-row-deposit><span>بیعانه الان</span><span data-sum-deposit></span></p>
      <p class="muted hide" style="font-size:14px;margin-top:8px" data-deposit-note>بیعانه از مبلغ نهایی کم می‌شود. مابقی در سالن پرداخت می‌شود.</p>
      <?php if ($depositOn && $trusted): ?><p class="muted" style="font-size:14px;margin-top:8px">شما مشتری همیشگی هستید؛ بیعانه لازم نیست.</p><?php endif; ?>
    </aside>
  </div>
</div>
