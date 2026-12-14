<?php $amounts = [300000, 500000, 1000000, 2000000]; $sel = (int)old('amount', 500000); ?>
<div class="wrap">
<section class="product">
  <figure class="product__media" style="aspect-ratio:4/5"><img src="<?= asset('img/interior-lux.jpg') ?>" alt="فضای گرم سالن" width="1600" height="2000" fetchpriority="high"></figure>
  <div class="product__info">
    <h1 style="font-size:var(--t-h2)">کارت هدیه</h1>
    <p class="t-lead">مبلغ را انتخاب کن و پیامی بنویس. بعد از پرداخت، کد کارت برای گیرنده پیامک می‌شود و در کیف پولش می‌نشیند.</p>
    <?php if (!auth()): ?>
      <p class="alert">برای خرید کارت هدیه اول <a class="link" href="<?= url('login') ?>">با شماره موبایل وارد شو</a>.</p>
    <?php endif; ?>
    <form method="post" action="<?= url('gift') ?>" class="stack-5">
      <?= csrf_field() ?>
      <fieldset style="border:0;padding:0;margin:0">
        <legend class="label" style="margin-bottom:8px">مبلغ</legend>
        <div class="seg">
          <?php foreach ($amounts as $a): ?><input type="radio" name="amount" id="a<?= $a ?>" value="<?= $a ?>" <?= checked($sel === $a) ?>><label for="a<?= $a ?>"><?= money($a) ?></label><?php endforeach; ?>
        </div>
      </fieldset>
      <div class="form-grid">
        <div class="field"><label for="rn">نام گیرنده</label><input class="input" id="rn" name="recipient_name" required maxlength="80" value="<?= e(old('recipient_name')) ?>" autocomplete="off"></div>
        <div class="field"><label for="rm">موبایل گیرنده</label><input class="input ltr" id="rm" name="recipient_mobile" required inputmode="tel" placeholder="09xxxxxxxxx" value="<?= e(old('recipient_mobile')) ?>" autocomplete="off"></div>
        <div class="field full"><label for="sn">از طرف</label><input class="input" id="sn" name="sender_name" maxlength="80" value="<?= e(old('sender_name', auth()['name'] ?? '')) ?>"></div>
        <div class="field full"><label for="msg">پیام (اختیاری)</label><textarea class="textarea" id="msg" name="message" maxlength="280"><?= e(old('message')) ?></textarea></div>
      </div>
      <button class="btn btn--lg btn--block">پرداخت و ارسال کارت</button>
      <p class="muted" style="font-size:14px">کارت هدیه یک سال اعتبار دارد و برای نوبت و خرید از فروشگاه قابل استفاده است.</p>
    </form>
  </div>
</section>
</div>
<?php clear_old(); ?>
