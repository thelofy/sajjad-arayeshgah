<?php include __DIR__ . '/_open.php';
$hp = array_filter(explode(',', (string)$u['hair_profile']));
$birth = $u['birth_date'] ? Jalali::format($u['birth_date'], 'Y/m/d') : '';
?>
<div class="acc__head"><h1 style="font-size:var(--t-h2)">مشخصات</h1></div>
<form method="post" action="<?= url('account/profile') ?>" class="stack-6" style="max-width:680px">
  <?= csrf_field() ?>
  <div class="form-grid">
    <div class="field"><label for="p-name">نام و نام خانوادگی</label><input class="input" id="p-name" name="name" required minlength="2" maxlength="100" value="<?= e((string)$u['name']) ?>" autocomplete="name"></div>
    <div class="field"><label for="p-mob">موبایل</label><input class="input ltr" id="p-mob" value="<?= e(fa_digits($u['mobile'])) ?>" disabled></div>
    <div class="field"><label for="p-email">ایمیل (اختیاری)</label><input class="input ltr" id="p-email" type="email" name="email" maxlength="150" value="<?= e((string)$u['email']) ?>" autocomplete="email"></div>
    <div class="field"><label for="p-birth">تاریخ تولد (اختیاری)</label><input class="input ltr" id="p-birth" name="birth" placeholder="۱۳۷۰/۰۶/۱۵" value="<?= e(fa_digits($birth)) ?>" inputmode="numeric"><p class="hint">روز تولد یک هدیه پیامک می‌شود.</p></div>
  </div>
  <fieldset style="border:0;padding:0;margin:0">
    <legend class="label" style="margin-bottom:8px">مو و صورت</legend>
    <div class="seg">
      <?php foreach (['straight' => 'موی صاف', 'wavy' => 'موج‌دار', 'curly' => 'فر', 'thin' => 'نازک', 'oval' => 'صورت بیضی', 'round' => 'صورت گرد', 'square' => 'صورت زاویه‌دار', 'long' => 'صورت کشیده'] as $k => $l): ?>
        <input type="checkbox" name="hair[]" id="hp-<?= $k ?>" value="<?= $k ?>"<?= checked(in_array($k, $hp, true)) ?>><label for="hp-<?= $k ?>"><?= $l ?></label>
      <?php endforeach; ?>
    </div>
  </fieldset>
  <div class="prefs">
    <fieldset style="border:0;padding:0;margin:0">
      <legend class="label" style="margin-bottom:8px">نوشیدنی همیشگی</legend>
      <div class="seg"><?php foreach (['espresso' => 'اسپرسو', 'tea' => 'چای', 'water' => 'آب', 'none' => 'هیچی'] as $k => $l): ?><input type="radio" name="drink" id="pd-<?= $k ?>" value="<?= $k ?>"<?= checked($u['pref_drink'] === $k) ?>><label for="pd-<?= $k ?>"><?= $l ?></label><?php endforeach; ?></div>
    </fieldset>
    <fieldset style="border:0;padding:0;margin:0">
      <legend class="label" style="margin-bottom:8px">حین کار</legend>
      <div class="seg"><input type="radio" name="mode" id="pm-chat" value="chat"<?= checked($u['pref_mode'] === 'chat') ?>><label for="pm-chat">گپ</label><input type="radio" name="mode" id="pm-quiet" value="quiet"<?= checked($u['pref_mode'] === 'quiet') ?>><label for="pm-quiet">سکوت</label></div>
    </fieldset>
  </div>
  <label class="check"><input type="checkbox" name="sms_opt_in" value="1"<?= checked((int)$u['sms_opt_in'] === 1) ?>><span>پیامک تخفیف‌ها و یادآوری زمان اصلاح بعدی را می‌خواهم (پیامک‌های نوبت همیشه ارسال می‌شود).</span></label>
  <div><button class="btn btn--lg">ذخیره</button></div>
</form>
<?php include __DIR__ . '/_close.php'; ?>
