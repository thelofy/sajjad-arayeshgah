<?php
$method = (string)old('fulfillment', $upcoming ? 'pickup' : 'post');
$memberOff = $memberPct ? (int)floor($subtotal * $memberPct / 100) : 0;
$couponOff = $coupon ? (int)$coupon['discount'] : 0;
$after = max(0, $subtotal - $memberOff - $couponOff);
$ship = ['post' => Orders::shippingCost('post', $after), 'courier' => Orders::shippingCost('courier', $after), 'pickup' => 0];
$defaults = ['recipient_name' => (string)($u['name'] ?? ''), 'recipient_mobile' => (string)$u['mobile']];
$val = fn(string $k): string => e((string)old($k, $last[$k] ?? ($defaults[$k] ?? '')));
?>
<div class="wrap">
  <header class="page-head" style="padding-bottom:var(--s-5)"><h1 style="font-size:var(--t-h2)">تکمیل خرید</h1></header>
  <form method="post" action="<?= url('checkout') ?>" class="wiz" data-checkout data-subtotal="<?= $after ?>" data-ship='<?= e(json_encode($ship)) ?>'>
    <?= csrf_field() ?>
    <div class="stack-6">
      <fieldset style="border:0;padding:0;margin:0">
        <legend><h2 style="font-size:22px;margin-bottom:var(--s-3)">روش تحویل</h2></legend>
        <label class="opt"><input type="radio" name="fulfillment" value="pickup"<?= checked($method === 'pickup') ?>><span class="opt__main"><span class="opt__title">تحویل در سالن</span><span class="opt__desc" style="display:block"><?= $upcoming ? 'همراه نوبت بعدی‌ات یا هر زمان در ساعت کاری' : 'در ساعت کاری سالن' ?></span></span><span class="opt__side">رایگان</span></label>
        <label class="opt"><input type="radio" name="fulfillment" value="post"<?= checked($method === 'post') ?>><span class="opt__main"><span class="opt__title">پست</span><span class="opt__desc" style="display:block">۲ تا ۵ روز کاری، همه شهرها</span></span><span class="opt__side"><?= $ship['post'] ? money($ship['post']) : 'رایگان' ?></span></label>
        <?php if (trim($courierCities) !== ''): ?>
        <label class="opt"><input type="radio" name="fulfillment" value="courier"<?= checked($method === 'courier') ?>><span class="opt__main"><span class="opt__title">پیک</span><span class="opt__desc" style="display:block">فقط <?= e($courierCities) ?>، همان روز یا روز بعد</span></span><span class="opt__side"><?= $ship['courier'] ? money($ship['courier']) : 'رایگان' ?></span></label>
        <?php endif; ?>
      </fieldset>

      <?php if ($upcoming): ?>
      <div class="field" data-when="pickup">
        <label for="bk">تحویل همراه نوبت</label>
        <select class="select" id="bk" name="booking_id">
          <?php foreach ($upcoming as $b): ?><option value="<?= (int)$b['id'] ?>"><?= e(Jalali::format($b['start_at'], 'l j F')) ?>، ساعت <?= fa_digits(date('H:i', strtotime($b['start_at']))) ?></option><?php endforeach; ?>
          <option value="0">بدون نوبت؛ خودم سر می‌زنم</option>
        </select>
      </div>
      <?php endif; ?>

      <div class="form-grid" data-when="post courier">
        <div class="field"><label for="c-name">نام گیرنده</label><input class="input" id="c-name" name="recipient_name" required maxlength="100" autocomplete="name" value="<?= $val('recipient_name') ?>"></div>
        <div class="field"><label for="c-mob">موبایل گیرنده</label><input class="input ltr" id="c-mob" name="recipient_mobile" required inputmode="tel" autocomplete="tel" value="<?= $val('recipient_mobile') ?>"></div>
        <div class="field"><label for="c-prov">استان</label><input class="input" id="c-prov" name="province" required maxlength="60" autocomplete="address-level1" value="<?= $val('province') ?>"></div>
        <div class="field"><label for="c-city">شهر</label><input class="input" id="c-city" name="city" required maxlength="60" autocomplete="address-level2" value="<?= $val('city') ?>"></div>
        <div class="field full"><label for="c-addr">آدرس کامل</label><textarea class="textarea" id="c-addr" name="address" required minlength="10" maxlength="400" autocomplete="street-address" style="min-height:80px"><?= $val('address') ?></textarea></div>
        <div class="field"><label for="c-post">کد پستی</label><input class="input ltr" id="c-post" name="postal_code" required inputmode="numeric" maxlength="12" autocomplete="postal-code" value="<?= $val('postal_code') ?>"><p class="hint">۱۰ رقم، بدون خط تیره</p></div>
      </div>
      <div class="field"><label for="c-note">توضیحات (اختیاری)</label><input class="input" id="c-note" name="note" maxlength="500" value="<?= e(old('note')) ?>"></div>
    </div>

    <aside class="summary" aria-label="خلاصه سفارش">
      <h3>سفارش شما</h3>
      <ul class="rows" style="margin:0 0 var(--s-4)">
        <?php foreach ($lines as $l): ?><li style="min-height:0;padding-block:6px;font-size:15px"><span><?= e($l['product']['name']) ?> × <?= fa_digits($l['qty']) ?></span><span class="rows__value"><?= money($l['total'], false) ?></span></li><?php endforeach; ?>
      </ul>
      <dl>
        <dt>جمع کالاها</dt><dd><?= money($subtotal) ?></dd>
        <?php if ($memberOff): ?><dt>تخفیف اشتراک</dt><dd>−<?= money($memberOff) ?></dd><?php endif; ?>
        <?php if ($couponOff): ?><dt>کد تخفیف</dt><dd>−<?= money($couponOff) ?></dd><?php endif; ?>
        <dt>ارسال</dt><dd data-ship-label><?= $ship[$method] ?? 0 ? money($ship[$method]) : 'رایگان' ?></dd>
      </dl>
      <p class="total"><span>قابل پرداخت</span><span data-total><?= money($after + ($ship[$method] ?? 0)) ?></span></p>
      <div class="stack-3 mt-4">
        <?php if ((int)$u['shop_credit'] > 0): ?><label class="check"><input type="checkbox" name="use_credit" value="1" checked><span>استفاده از اعتبار خرید (<?= money($u['shop_credit']) ?>)</span></label><?php endif; ?>
        <?php if ((int)$u['wallet_balance'] > 0): ?><label class="check"><input type="checkbox" name="use_wallet" value="1"><span>پرداخت از کیف پول (<?= money($u['wallet_balance']) ?>)</span></label><?php endif; ?>
      </div>
      <button class="btn btn--lg btn--block mt-5">پرداخت و ثبت سفارش</button>
    </aside>
  </form>

  <form method="post" action="<?= url('cart/coupon') ?>" class="field" style="max-width:420px;padding-bottom:var(--s-9)">
    <?= csrf_field() ?>
    <label for="cc">کد تخفیف</label>
    <div style="display:flex;gap:8px"><input class="input ltr" id="cc" name="coupon" maxlength="32" value="<?= e($_SESSION['cart_coupon'] ?? '') ?>" autocomplete="off"><button class="btn btn--ghost"><?= $coupon ? 'تغییر' : 'اعمال' ?></button></div>
    <?php if ($coupon): ?><p class="hint" style="color:var(--ok)">کد <?= e($_SESSION['cart_coupon']) ?> اعمال شد.</p><?php endif; ?>
  </form>
</div>
<?php clear_old(); ?>
