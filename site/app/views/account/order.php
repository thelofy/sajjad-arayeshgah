<?php include __DIR__ . '/_open.php'; ?>
<div class="acc__head">
  <div>
    <p class="crumbs"><a href="<?= url('account/orders') ?>">سفارش‌ها</a></p>
    <h1 style="font-size:var(--t-h2)">سفارش <span class="ltr"><?= e($o['code']) ?></span></h1>
    <p class="muted"><?= jdate($o['created_at'], 'j F Y، H:i') ?></p>
  </div>
  <span class="badge badge--<?= status_tone($o['status']) ?>"><?= e(status_label($o['status'])) ?></span>
</div>
<table class="cart-table">
  <thead><tr><th>محصول</th><th>تعداد</th><th>مبلغ</th></tr></thead>
  <tbody>
  <?php foreach ($items as $it): ?>
    <tr><td><div class="cart-line"><img src="<?= e(upload_url($it['image'], asset('img/tools.jpg'))) ?>" alt="" width="64" height="64" loading="lazy"><?php if ($it['slug']): ?><a class="link" href="<?= url('product/' . $it['slug']) ?>"><?= e($it['name']) ?></a><?php else: ?><?= e($it['name']) ?><?php endif; ?></div></td><td class="tnum"><?= fa_digits((int)$it['qty']) ?></td><td class="price"><?= money((int)$it['price'] * (int)$it['qty']) ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
<div class="grid mt-6">
  <div class="panel span-6">
    <dl class="kv">
      <dt>جمع کالاها</dt><dd><?= money($o['subtotal']) ?></dd>
      <?php if ((int)$o['discount']): ?><dt>تخفیف</dt><dd>−<?= money($o['discount']) ?></dd><?php endif; ?>
      <dt>ارسال</dt><dd><?= (int)$o['shipping'] ? money($o['shipping']) : 'رایگان' ?></dd>
      <?php if ((int)$o['credit_used']): ?><dt>اعتبار خرید</dt><dd>−<?= money($o['credit_used']) ?></dd><?php endif; ?>
      <?php if ((int)$o['wallet_used']): ?><dt>کیف پول</dt><dd>−<?= money($o['wallet_used']) ?></dd><?php endif; ?>
      <dt>پرداخت</dt><dd><strong><?= money($o['total']) ?></strong></dd>
    </dl>
  </div>
  <div class="panel span-6">
    <?php if ($o['fulfillment'] === 'pickup'): ?>
      <p class="opt__title">تحویل در سالن</p>
      <p class="muted mt-2"><?= $o['status'] === 'ready_pickup' ? 'آماده تحویل است.' : 'وقتی آماده شد پیامک می‌گیری.' ?></p>
    <?php else: ?>
      <p class="opt__title"><?= $o['fulfillment'] === 'courier' ? 'ارسال با پیک' : 'ارسال پستی' ?></p>
      <p class="mt-2"><?= e($o['recipient_name']) ?>، <span class="ltr"><?= e(fa_digits((string)$o['recipient_mobile'])) ?></span></p>
      <p class="muted"><?= e($o['province'] . '، ' . $o['city'] . '، ' . $o['address']) ?></p>
      <?php if ($o['tracking_code']): ?><p class="mt-2">کد رهگیری: <strong class="ltr"><?= e($o['tracking_code']) ?></strong></p><?php endif; ?>
    <?php endif; ?>
  </div>
</div>
<?php if ($o['status'] === 'awaiting_payment'): ?>
  <form method="post" action="<?= url('pay/order/' . $o['code']) ?>" class="mt-6"><?= csrf_field() ?><button class="btn btn--lg">پرداخت <?= money($o['total']) ?></button></form>
<?php endif; ?>
<?php include __DIR__ . '/_close.php'; ?>
