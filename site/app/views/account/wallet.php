<?php include __DIR__ . '/_open.php'; ?>
<div class="acc__head"><h1 style="font-size:var(--t-h2)">کیف پول</h1></div>
<div class="stat-row" style="grid-template-columns:repeat(2,minmax(0,1fr))">
  <div class="stat"><small>موجودی</small><strong><?= money($u['wallet_balance'], false) ?> <em>تومان</em></strong></div>
  <div class="stat"><small>اعتبار خرید (فقط فروشگاه)</small><strong><?= money($u['shop_credit'], false) ?> <em>تومان</em></strong></div>
</div>
<div class="grid">
  <form method="post" action="<?= url('account/wallet/topup') ?>" class="panel span-6 stack-3">
    <?= csrf_field() ?>
    <p class="opt__title">افزایش موجودی</p>
    <div class="seg">
      <?php foreach ([200000, 500000, 1000000] as $i => $a): ?><input type="radio" name="amount" id="ta<?= $a ?>" value="<?= $a ?>"<?= checked($i === 1) ?>><label for="ta<?= $a ?>"><?= money($a) ?></label><?php endforeach; ?>
    </div>
    <div><button class="btn">پرداخت</button></div>
  </form>
  <form method="post" action="<?= url('account/gift') ?>" class="panel span-6 stack-3">
    <?= csrf_field() ?>
    <label class="opt__title" for="gc">کد کارت هدیه</label>
    <div style="display:flex;gap:8px"><input class="input ltr" id="gc" name="code" maxlength="20" autocomplete="off" required><button class="btn btn--ghost">ثبت</button></div>
  </form>
</div>
<h2 class="mt-7" style="font-size:22px">گردش حساب</h2>
<?php if (!$tx): ?>
  <p class="empty mt-4">تراکنشی نیست.</p>
<?php else: ?>
  <ul class="list mt-4">
    <?php foreach ($tx as $t): ?>
      <li><span><?= e($t['reason']) ?><br><small class="muted"><?= jdate($t['created_at'], 'j F Y، H:i') ?>، <?= $t['wallet'] === 'shop' ? 'اعتبار خرید' : 'کیف پول' ?></small></span><span class="price" style="color:<?= (int)$t['amount'] >= 0 ? 'var(--ok)' : 'var(--ink)' ?>"><?= (int)$t['amount'] >= 0 ? '+' : '−' ?><?= money(abs((int)$t['amount'])) ?></span></li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
<?php include __DIR__ . '/_close.php'; ?>
