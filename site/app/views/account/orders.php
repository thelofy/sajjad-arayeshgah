<?php include __DIR__ . '/_open.php'; ?>
<div class="acc__head"><h1 style="font-size:var(--t-h2)">سفارش‌های من</h1></div>
<?php if (!$rows): ?>
  <p class="empty">هنوز سفارشی نداری. <a class="link" href="<?= url('shop') ?>">فروشگاه</a></p>
<?php else: ?>
  <ul class="list">
    <?php foreach ($rows as $o): ?>
      <li>
        <a href="<?= url('account/orders/' . $o['code']) ?>"><strong class="ltr"><?= e($o['code']) ?></strong><br><span class="muted"><?= jdate($o['created_at'], 'j F Y') ?>، <?= money($o['total']) ?>، <?= ['post' => 'پست', 'courier' => 'پیک', 'pickup' => 'تحویل در سالن'][$o['fulfillment']] ?? '' ?></span></a>
        <span class="badge badge--<?= status_tone($o['status']) ?>"><?= e(status_label($o['status'])) ?></span>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
<?php include __DIR__ . '/_close.php'; ?>
